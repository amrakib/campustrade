<?php

namespace App\Services;

use App\Enums\AdminActionType;
use App\Enums\PayoutMethod;
use App\Enums\PayoutStatus;
use App\Enums\WalletTransactionType;
use App\Exceptions\TrustRefusal;
use App\Models\AdminAction;
use App\Models\Listing;
use App\Models\Order;
use App\Models\PayoutRequest;
use App\Models\Rental;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * F20: a seller's wallet. The balance changes only here: the wallet row is locked FOR UPDATE inside a
 * transaction and every change writes a ledger row (wallet_transactions) with the balance after it.
 * Money is integer poisha in PHP (CartSummary::poisha) and numeric(12,2) in the database; CHECK
 * (balance >= 0) and a unique index per source are the database backstops, so a sale can never be credited twice.
 *
 * Other features credit through credit(): a finished rental (rental_credit) or a returned deposit (deposit_refund).
 */
class WalletService
{
    public function __construct(private readonly NotificationService $notifications) {}

    /** The seller earns the sale price minus the commission already stored on the order. Safe to call twice. */
    public function creditSale(Order $order): ?WalletTransaction
    {
        $net = CartSummary::poisha($order->subtotal) - CartSummary::poisha($order->commission_amount);
        if ($net <= 0) {
            return null;
        }

        $seller = User::query()->findOrFail($order->seller_id);

        return $this->credit($seller, WalletTransactionType::SaleCredit, $net, $order, "Sale {$order->number}");
    }

    /**
     * F12 settlement: the owner earns the rent minus the platform commission, plus the late and damage fees kept from
     * the deposit; the renter gets the rest of the deposit back. Each is credited once per rental, so it is safe to call
     * twice. Commission applies to the rent only (rentals store no commission, so today's rate is used).
     */
    public function settleRental(Rental $rental): void
    {
        $shares = $this->rentalShares($rental);

        if ($shares['owner'] > 0) {
            $this->credit(User::query()->findOrFail($shares['owner_id']), WalletTransactionType::RentalCredit, $shares['owner'], $rental, "Rental of {$shares['title']}");
        }
        if ($shares['refund'] > 0) {
            $this->credit(User::query()->findOrFail($rental->renter_id), WalletTransactionType::DepositRefund, $shares['refund'], $rental, "Deposit refund for {$shares['title']}");
        }
    }

    /** @return array{owner_id: int, title: string, owner: int, refund: int} what a settled rental pays each side, in poisha */
    public function rentalShares(Rental $rental): array
    {
        // Queried, not read from a relation: the project forbids lazy loading.
        $listing = Listing::query()->select(['id', 'title', 'user_id'])->findOrFail($rental->listing_id);

        $rent = CartSummary::poisha($rental->rental_amount);
        $commission = (int) round($rent * (float) config('campustrade.commission_rate'));
        $refund = CartSummary::poisha($rental->deposit_refund ?? 0);
        $kept = CartSummary::poisha($rental->deposit_amount) - $refund;

        return ['owner_id' => $listing->user_id, 'title' => $listing->title, 'owner' => $rent - $commission + $kept, 'refund' => $refund];
    }

    /**
     * Add money to a student's wallet once per source. Returns null when this source was credited before.
     * Call it inside the transaction that earned the money, so both succeed or neither does.
     */
    public function credit(User $user, WalletTransactionType $type, int $poisha, Model $source, string $description): ?WalletTransaction
    {
        if ($poisha <= 0) {
            throw new \InvalidArgumentException('A credit must be a positive amount.');
        }

        return DB::transaction(function () use ($user, $type, $poisha, $source, $description) {
            $wallet = $this->lockedWallet($user->id);

            $already = WalletTransaction::query()
                ->where('wallet_id', $wallet->id)->where('type', $type)
                ->where('source_type', $source->getMorphClass())->where('source_id', $source->getKey())
                ->exists();
            if ($already) {
                return null;
            }

            $after = CartSummary::poisha($wallet->balance) + $poisha;
            $entry = $wallet->transactions()->create([
                'type' => $type,
                'amount' => $this->decimal($poisha),
                'balance_after' => $this->decimal($after),
                'source_type' => $source->getMorphClass(),
                'source_id' => $source->getKey(),
                'description' => $description,
            ]);
            $wallet->forceFill(['balance' => $this->decimal($after)])->save();

            return $entry;
        });
    }

    /** What the student can ask to withdraw now: the balance minus payouts still waiting for an admin. */
    public function available(User $user): int
    {
        $wallet = Wallet::query()->where('user_id', $user->id)->first();

        return $wallet ? CartSummary::poisha($wallet->balance) - $this->pending($wallet) : 0;
    }

    public function requestPayout(User $user, int $poisha, PayoutMethod $method, string $account): PayoutRequest
    {
        if ($user->isSuspended()) {
            throw TrustRefusal::because("Your account is suspended, so you can't withdraw right now.");
        }
        if ($user->isAdmin()) {
            throw TrustRefusal::because('Admins do not have a wallet.');
        }
        if ($poisha <= 0) {
            throw TrustRefusal::because('Enter an amount above zero.');
        }

        $payout = DB::transaction(function () use ($user, $poisha, $method, $account) {
            $wallet = $this->lockedWallet($user->id);
            $available = CartSummary::poisha($wallet->balance) - $this->pending($wallet);

            if ($poisha > $available) {
                throw TrustRefusal::because($available > 0
                    ? 'You can withdraw up to '.CartSummary::money($available).' right now.'
                    : "You don't have anything to withdraw right now.");
            }

            $payout = new PayoutRequest(['amount' => $this->decimal($poisha), 'method' => $method, 'account_number' => $account]);
            $payout->wallet()->associate($wallet)->save();

            return $payout;
        });

        return $payout;
    }

    public function approve(PayoutRequest $payout, User $admin, ?string $note): void
    {
        $this->mustBeAdmin($admin);

        $userId = DB::transaction(function () use ($payout, $admin, $note) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->id);
            if ($locked->status !== PayoutStatus::Pending) {
                throw TrustRefusal::because('This payout was already handled.');
            }

            $wallet = Wallet::query()->lockForUpdate()->findOrFail($locked->wallet_id);
            $amount = CartSummary::poisha($locked->amount);
            $balance = CartSummary::poisha($wallet->balance);

            if ($amount > $balance) {
                throw TrustRefusal::because('The wallet no longer has enough balance for this payout. Reject it.');
            }

            $wallet->transactions()->create([
                'type' => WalletTransactionType::Payout,
                'amount' => $this->decimal(-$amount),
                'balance_after' => $this->decimal($balance - $amount),
                'source_type' => $locked->getMorphClass(),
                'source_id' => $locked->id,
                'description' => 'Payout to '.$locked->method->label().' '.$locked->account_number,
            ]);
            $wallet->forceFill(['balance' => $this->decimal($balance - $amount)])->save();

            $this->close($locked, $admin, PayoutStatus::Approved, AdminActionType::ApprovePayout, $note);

            return $wallet->user_id;
        });

        $this->tellSeller($userId, 'Your payout was approved',
            CartSummary::moneyFromDecimal($payout->fresh()->amount).' is on its way to your account.'.($note ? " Note: {$note}" : ''));
    }

    public function reject(PayoutRequest $payout, User $admin, string $note): void
    {
        $this->mustBeAdmin($admin);

        $userId = DB::transaction(function () use ($payout, $admin, $note) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->id);
            if ($locked->status !== PayoutStatus::Pending) {
                throw TrustRefusal::because('This payout was already handled.');
            }

            $this->close($locked, $admin, PayoutStatus::Rejected, AdminActionType::RejectPayout, $note);

            return Wallet::query()->findOrFail($locked->wallet_id)->user_id;
        });

        $this->tellSeller($userId, 'Your payout was not approved', "Your balance is unchanged. Reason: {$note}");
    }

    // ---- internals ---------------------------------------------------------------------------------------

    private function close(PayoutRequest $payout, User $admin, PayoutStatus $status, AdminActionType $action, ?string $note): void
    {
        $payout->forceFill([
            'status' => $status,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
            'note' => filled($note) ? trim($note) : null,
        ])->save();

        AdminAction::query()->create([
            'admin_id' => $admin->id,
            'action' => $action,
            'target_type' => $payout->getMorphClass(),
            'target_id' => $payout->id,
            'note' => filled($note) ? trim($note) : null,
        ]);
    }

    private function tellSeller(int $userId, string $title, string $body): void
    {
        if ($user = User::query()->find($userId)) {
            $this->notifications->notify($user, 'payout', $title, $body, route('wallet.show'), email: true);
        }
    }

    /** The student's wallet row, created on first use (race-safe) and locked until the transaction ends. */
    private function lockedWallet(int $userId): Wallet
    {
        Wallet::query()->insertOrIgnore(['user_id' => $userId, 'created_at' => now(), 'updated_at' => now()]);

        return Wallet::query()->where('user_id', $userId)->lockForUpdate()->firstOrFail();
    }

    private function pending(Wallet $wallet): int
    {
        return CartSummary::poisha(
            PayoutRequest::query()->where('wallet_id', $wallet->id)->where('status', PayoutStatus::Pending)->sum('amount'),
        );
    }

    /** 12345 → "123.45" (negative too). */
    private function decimal(int $poisha): string
    {
        return number_format($poisha / 100, 2, '.', '');
    }

    private function mustBeAdmin(User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Only admins can review payouts.');
        }
    }
}
