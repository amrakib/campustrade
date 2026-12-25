<?php

namespace App\Http\Controllers;

use App\Enums\PayoutMethod;
use App\Exceptions\TrustRefusal;
use App\Http\Requests\RequestPayoutRequest;
use App\Models\Wallet;
use App\Services\CartSummary;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F20: a seller's balance, history and payout requests. An admin approves each payout (/admin/payouts). */
class WalletController extends Controller
{
    public function __construct(private readonly WalletService $wallets) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $wallet = Wallet::query()->where('user_id', $user->id)->first();

        $balance = $wallet ? CartSummary::poisha($wallet->balance) : 0;
        $available = $wallet ? $this->wallets->available($user) : 0;

        return view('wallet.show', [
            'balance' => CartSummary::money($balance),
            'available' => CartSummary::money(max($available, 0)),
            'pending' => $balance - $available > 0 ? CartSummary::money($balance - $available) : null,
            'canWithdraw' => $available > 0 && ! $user->isSuspended() && ! $user->isAdmin(),
            'transactions' => $wallet?->transactions()->paginate(15),
            'payouts' => $wallet?->payoutRequests()->latest('id')->limit(10)->get() ?? collect(),
            'methods' => PayoutMethod::cases(),
        ]);
    }

    public function storePayout(RequestPayoutRequest $request): RedirectResponse
    {
        try {
            $this->wallets->requestPayout(
                $request->user(),
                CartSummary::poisha($request->validated('amount')),
                PayoutMethod::from($request->validated('method')),
                trim($request->validated('account_number')),
            );
        } catch (TrustRefusal $refusal) {
            return back()->withErrors(['amount' => $refusal->getMessage()])->withInput();
        }

        return redirect()->route('wallet.show')->with('status', 'Payout requested. An admin will review it.');
    }
}
