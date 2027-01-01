<?php

use App\Enums\WalletTransactionType;
use App\Models\AdminAction;
use App\Models\Listing;
use App\Models\Order;
use App\Models\PayoutRequest;
use App\Models\Rental;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\NavCounts;
use App\Services\OrderService;
use App\Services\RentalReturnService;
use App\Services\WalletService;

/* F20 Wallet and payouts: sellers are paid when a buyer confirms, and withdraw with an admin's approval. */

beforeEach(function () {
    $this->buyer = User::factory()->create(['name' => 'Rafi Buyer']);
    $this->seller = User::factory()->create(['name' => 'Mehjabin Seller']);
    $this->admin = User::factory()->admin()->create(['name' => 'Ada Admin']);
});

/** A handed-over order worth Tk 750 with a Tk 37.50 commission, ready for the buyer to confirm. */
function handedOver(User $buyer, User $seller): Order
{
    $order = orderBetween($buyer, $seller, 'handed_over');
    $order->forceFill(['subtotal' => 750, 'commission_amount' => 37.50])->save();

    return $order->fresh();
}

function fund(User $user, float $balance): Wallet
{
    return Wallet::factory()->create(['user_id' => $user->id, 'balance' => $balance]);
}

function asksForPayout(User $user, array $data = [])
{
    return test()->actingAs($user)->post(route('wallet.payouts.store'), $data + ['amount' => '500', 'method' => 'bkash', 'account_number' => '01712345678']);
}

// ---- Earning -----------------------------------------------------------------------------------------------

it('pays the seller the price minus the commission when the buyer confirms receipt', function () {
    $order = handedOver($this->buyer, $this->seller);

    $this->actingAs($this->buyer)->post(route('orders.complete', $order))->assertRedirect();

    $wallet = Wallet::where('user_id', $this->seller->id)->sole();
    $entry = WalletTransaction::sole();
    expect($wallet->balance)->toBe('712.50')
        ->and($entry->type)->toBe(WalletTransactionType::SaleCredit)
        ->and($entry->amount)->toBe('712.50')->and($entry->balance_after)->toBe('712.50')
        ->and($entry->source_type)->toBe('order')->and($entry->source_id)->toBe($order->id)
        ->and($entry->description)->toBe("Sale {$order->number}");

    $alert = $this->seller->notifications()->where('data->kind', 'wallet')->first();
    expect($alert->data['title'])->toBe('You earned Tk 712.50');
});

it('credits an order only once', function () {
    $order = handedOver($this->buyer, $this->seller);
    app(OrderService::class)->completeByBuyer($order, $this->buyer);

    expect(app(WalletService::class)->creditSale($order->fresh()))->toBeNull()
        ->and(WalletTransaction::count())->toBe(1)
        ->and(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('712.50');
});

it('adds up several sales', function () {
    app(OrderService::class)->completeByBuyer(handedOver($this->buyer, $this->seller), $this->buyer);
    app(OrderService::class)->completeByBuyer(handedOver($this->buyer, $this->seller), $this->buyer);

    expect(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('1425.00')
        ->and(WalletTransaction::orderBy('id')->pluck('balance_after')->all())->toBe(['712.50', '1425.00']);
});

it('pays out when an order completes by itself after the waiting period', function () {
    $order = handedOver($this->buyer, $this->seller);
    $order->forceFill(['handed_over_at' => now()->subDays(2)])->save();

    expect(app(OrderService::class)->autoComplete())->toBe(1)
        ->and(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('712.50');
});

it('pays nothing for an order that is not complete', function () {
    orderBetween($this->buyer, $this->seller, 'confirmed');
    $cancelled = orderBetween($this->buyer, $this->seller, 'placed');
    app(OrderService::class)->cancel($cancelled, $this->seller, 'Changed my mind');

    expect(Wallet::where('user_id', $this->seller->id)->exists())->toBeFalse(); // the cancelled one is refunded: RefundTest
});

it('lets other features credit a wallet once per source and type', function () {
    $source = orderBetween($this->buyer, $this->seller, 'completed');
    $wallets = app(WalletService::class);

    expect($wallets->credit($this->seller, WalletTransactionType::RentalCredit, 5000, $source, 'Rental'))->not->toBeNull()
        ->and($wallets->credit($this->seller, WalletTransactionType::RentalCredit, 5000, $source, 'Rental'))->toBeNull()
        ->and($wallets->credit($this->seller, WalletTransactionType::DepositRefund, 2500, $source, 'Deposit'))->not->toBeNull()
        ->and(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('75.00');
});

// ---- The wallet page ---------------------------------------------------------------------------------------

it('shows the balance, what can be withdrawn and the history', function () {
    app(OrderService::class)->completeByBuyer(handedOver($this->buyer, $this->seller), $this->buyer);

    $this->actingAs($this->seller)->get(route('wallet.show'))
        ->assertOk()->assertSee('Tk 712.50')->assertSee('Available to withdraw')->assertSee('+Tk 712.50')->assertSee('Request payout');
});

it('shows an empty wallet to a student who has not sold anything', function () {
    $this->actingAs($this->buyer)->get(route('wallet.show'))
        ->assertOk()->assertSee('Tk 0')->assertSee('Nothing yet')->assertDontSee('Request payout');
});

it('sends signed-out visitors to log in', function () {
    $this->get(route('wallet.show'))->assertRedirect(route('login'));
});

// ---- Asking for a payout -----------------------------------------------------------------------------------

it('lets a seller request a payout', function () {
    fund($this->seller, 1000);

    asksForPayout($this->seller)->assertRedirect(route('wallet.show'))->assertSessionHas('status');

    $payout = PayoutRequest::sole();
    expect($payout->amount)->toBe('500.00')->and($payout->method->value)->toBe('bkash')->and($payout->account_number)->toBe('01712345678')
        ->and($payout->status->value)->toBe('pending')
        ->and(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('1000.00'); // nothing leaves until an admin approves
});

it('does not let waiting requests be withdrawn twice', function () {
    fund($this->seller, 1000);

    asksForPayout($this->seller);
    asksForPayout($this->seller, ['amount' => '600'])->assertSessionHasErrors('amount');

    expect(PayoutRequest::count())->toBe(1);
    asksForPayout($this->seller, ['amount' => '500'])->assertSessionHasNoErrors();
    expect(PayoutRequest::count())->toBe(2);
});

it('refuses more than the balance, and an empty wallet', function () {
    asksForPayout($this->seller)->assertSessionHasErrors('amount'); // no earnings yet; the refusal rolls back, leaving no wallet row

    fund($this->seller, 300);
    asksForPayout($this->seller)->assertSessionHasErrors('amount');
    asksForPayout($this->seller, ['amount' => '300'])->assertSessionHasNoErrors();

    expect(PayoutRequest::count())->toBe(1);
});

it('checks the payout form', function (array $data) {
    fund($this->seller, 1000);

    asksForPayout($this->seller, $data)->assertSessionHasErrors();

    expect(PayoutRequest::count())->toBe(0);
})->with([
    'zero' => [['amount' => '0']],
    'negative' => [['amount' => '-50']],
    'not a number' => [['amount' => 'lots']],
    'three decimals' => [['amount' => '10.555']],
    'unknown method' => [['method' => 'paypal']],
    'short bkash number' => [['account_number' => '0171234']],
    'letters in a bkash number' => [['account_number' => '0171234abcd']],
    'empty account' => [['account_number' => '']],
    'short bank account' => [['method' => 'bank', 'account_number' => '123']],
]);

it('accepts a bank account', function () {
    fund($this->seller, 1000);

    asksForPayout($this->seller, ['method' => 'bank', 'account_number' => 'BRAC-1234567890'])->assertSessionHasNoErrors();

    expect(PayoutRequest::sole()->method->value)->toBe('bank');
});

it('does not pay out to a suspended student', function () {
    $suspended = User::factory()->suspended()->create();
    fund($suspended, 1000);

    asksForPayout($suspended)->assertSessionHasErrors('amount');

    expect(PayoutRequest::count())->toBe(0);
});

// ---- The admin decides -------------------------------------------------------------------------------------

it('approves a payout: the money leaves the wallet, in the ledger, logged and told', function () {
    fund($this->seller, 1000);
    asksForPayout($this->seller);
    $payout = PayoutRequest::sole();

    $this->actingAs($this->admin)->post(route('admin.payouts.approve', $payout), ['note' => 'Sent by bKash.'])
        ->assertRedirect(route('admin.payouts.index'))->assertSessionHas('status');

    $entry = WalletTransaction::sole();
    $action = AdminAction::sole();
    expect($payout->fresh()->status->value)->toBe('approved')->and($payout->fresh()->reviewed_by)->toBe($this->admin->id)->and($payout->fresh()->note)->toBe('Sent by bKash.')
        ->and(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('500.00')
        ->and($entry->type)->toBe(WalletTransactionType::Payout)->and($entry->amount)->toBe('-500.00')->and($entry->balance_after)->toBe('500.00')
        ->and($entry->source_type)->toBe('payout_request')->and($entry->source_id)->toBe($payout->id)
        ->and($action->action->value)->toBe('approve_payout')->and($action->target_type)->toBe('payout_request')->and($action->target_id)->toBe($payout->id)
        ->and($this->seller->notifications()->where('data->title', 'Your payout was approved')->exists())->toBeTrue();
});

it('pays a payout only once', function () {
    fund($this->seller, 1000);
    asksForPayout($this->seller);
    $payout = PayoutRequest::sole();

    $this->actingAs($this->admin)->post(route('admin.payouts.approve', $payout));
    $this->actingAs($this->admin)->post(route('admin.payouts.approve', $payout))->assertSessionHasErrors('payout');

    expect(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('500.00')->and(WalletTransaction::count())->toBe(1);
});

it('refuses to approve when the balance has fallen below the amount', function () {
    $wallet = fund($this->seller, 1000);
    asksForPayout($this->seller);
    $wallet->forceFill(['balance' => 100])->save();

    $this->actingAs($this->admin)->post(route('admin.payouts.approve', PayoutRequest::sole()))->assertSessionHasErrors('payout');

    expect(PayoutRequest::sole()->status->value)->toBe('pending')->and(WalletTransaction::count())->toBe(0);
});

it('rejects a payout with a reason: the balance stays and the money can be requested again', function () {
    fund($this->seller, 1000);
    asksForPayout($this->seller);
    $payout = PayoutRequest::sole();

    $this->actingAs($this->admin)->post(route('admin.payouts.reject', $payout))->assertSessionHasErrors('note');
    expect($payout->fresh()->status->value)->toBe('pending');

    $this->actingAs($this->admin)->post(route('admin.payouts.reject', $payout), ['note' => 'The number looks wrong.'])->assertRedirect(route('admin.payouts.index'));

    expect($payout->fresh()->status->value)->toBe('rejected')->and($payout->fresh()->note)->toBe('The number looks wrong.')
        ->and(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('1000.00')->and(WalletTransaction::count())->toBe(0)
        ->and(AdminAction::sole()->action->value)->toBe('reject_payout')
        ->and($this->seller->notifications()->where('data->title', 'Your payout was not approved')->first()->data['body'])->toContain('The number looks wrong.');

    asksForPayout($this->seller, ['amount' => '1000'])->assertSessionHasNoErrors();
});

it('keeps payout decisions for admins', function () {
    fund($this->seller, 1000);
    asksForPayout($this->seller);
    $payout = PayoutRequest::sole();

    $this->actingAs($this->seller)->post(route('admin.payouts.approve', $payout))->assertForbidden();
    $this->actingAs($this->seller)->post(route('admin.payouts.reject', $payout), ['note' => 'No'])->assertForbidden();

    expect($payout->fresh()->status->value)->toBe('pending');
});

it('lists payouts for the admin and counts the waiting ones in the navbar badge', function () {
    fund($this->seller, 1000);
    asksForPayout($this->seller);

    $this->actingAs($this->admin)->get(route('admin.payouts.index'))
        ->assertOk()->assertSee('Mehjabin')->assertSee('Tk 500')->assertSee('01712345678')->assertSee('Approve');

    expect(app(NavCounts::class)->for($this->admin)['admin'])->toBe(1);

    $this->actingAs($this->admin)->post(route('admin.payouts.approve', PayoutRequest::sole()));
    $this->actingAs($this->admin)->get(route('admin.payouts.index'))->assertSee('No payouts waiting');
    $this->actingAs($this->admin)->get(route('admin.payouts.index', ['filter' => 'all']))->assertSee('Approved');
});

// ---- Rentals -----------------------------------------------------------------------------------------------

/** An active two-day rental of a Tk 200/day camera (rent Tk 400, deposit Tk 1,000) that ends $endsInDays from today. */
function activeRental(User $renter, User $owner, int $endsInDays = 0): Rental
{
    $camera = Listing::factory()->forRent()->create(['user_id' => $owner->id, 'title' => 'DSLR camera', 'daily_rate' => 200, 'deposit_amount' => 1000]);
    $end = today()->addDays($endsInDays);

    return Rental::factory()->between($end->copy()->subDay()->toDateString(), $end->toDateString())->create([
        'listing_id' => $camera->id, 'renter_id' => $renter->id, 'status' => 'active', 'picked_up_at' => now()->subDay(),
        'daily_rate' => 200, 'rental_amount' => 400, 'deposit_amount' => 1000,
    ]);
}

it('pays the owner the rent minus commission and refunds the whole deposit to the renter on an on-time return', function () {
    $rental = activeRental($this->buyer, $this->seller);

    app(RentalReturnService::class)->settle($rental, $this->seller, today());

    $ownerEntry = WalletTransaction::where('type', WalletTransactionType::RentalCredit)->sole();
    $renterEntry = WalletTransaction::where('type', WalletTransactionType::DepositRefund)->sole();
    expect(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('380.00') // 400 - 5%
        ->and($ownerEntry->amount)->toBe('380.00')->and($ownerEntry->source_type)->toBe('rental')->and($ownerEntry->source_id)->toBe($rental->id)
        ->and(Wallet::where('user_id', $this->buyer->id)->sole()->balance)->toBe('1000.00')
        ->and($renterEntry->amount)->toBe('1000.00')->and($renterEntry->source_id)->toBe($rental->id);

    $alert = $this->seller->notifications()->where('data->kind', 'wallet')->first();
    expect($alert->data['title'])->toBe('You earned Tk 380');
});

it('adds the late and damage fees kept from the deposit to the owner and refunds only the rest', function () {
    $rental = activeRental($this->buyer, $this->seller, -2); // two days overdue: Tk 200 x 2 = Tk 400 late fee

    app(RentalReturnService::class)->settle($rental, $this->seller, today(), 10000, 'Cracked lens cap'); // plus Tk 100 damage

    // owner: 380 rent after commission + 500 kept; renter: 1,000 - 500 = 500
    expect(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('880.00')
        ->and(Wallet::where('user_id', $this->buyer->id)->sole()->balance)->toBe('500.00');
});

it('refunds nothing when the fees use up the whole deposit', function () {
    $rental = activeRental($this->buyer, $this->seller);

    app(RentalReturnService::class)->settle($rental, $this->seller, today(), 150000, 'Camera destroyed'); // Tk 1,500 damage > Tk 1,000 deposit

    expect(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('1380.00') // 380 + the whole deposit
        ->and(Wallet::where('user_id', $this->buyer->id)->exists())->toBeFalse();
});

it('settles a rental into the wallets only once', function () {
    $rental = activeRental($this->buyer, $this->seller);
    app(RentalReturnService::class)->settle($rental, $this->seller, today());

    app(WalletService::class)->settleRental($rental->fresh());

    expect(WalletTransaction::count())->toBe(2)
        ->and(Wallet::where('user_id', $this->seller->id)->sole()->balance)->toBe('380.00')
        ->and(Wallet::where('user_id', $this->buyer->id)->sole()->balance)->toBe('1000.00');
});

it('pays nothing for a rental that is not settled yet', function () {
    activeRental($this->buyer, $this->seller);

    expect(WalletTransaction::count())->toBe(0);
});
