<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Exceptions\TrustRefusal;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewPayoutRequest;
use App\Models\PayoutRequest;
use App\Services\WalletService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** F20: payout requests waiting for an admin. Approving takes the money out of the wallet; rejecting leaves it. */
class PayoutController extends Controller
{
    public function __construct(private readonly WalletService $wallets) {}

    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'all' ? 'all' : 'pending';

        $payouts = PayoutRequest::query()
            ->with(['wallet.user', 'reviewer'])
            ->when($filter === 'pending', fn ($q) => $q->where('status', PayoutStatus::Pending))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.payouts.index', ['payouts' => $payouts, 'filter' => $filter]);
    }

    public function approve(ReviewPayoutRequest $request, PayoutRequest $payoutRequest): RedirectResponse
    {
        return $this->run(fn () => $this->wallets->approve($payoutRequest, $request->user(), $request->validated('note')), 'Payout approved and taken from the wallet.');
    }

    public function reject(ReviewPayoutRequest $request, PayoutRequest $payoutRequest): RedirectResponse
    {
        return $this->run(fn () => $this->wallets->reject($payoutRequest, $request->user(), $request->validated('note')), 'Payout rejected. The balance is unchanged.');
    }

    private function run(callable $action, string $done): RedirectResponse
    {
        try {
            $action();
        } catch (TrustRefusal $refusal) {
            return back()->withErrors(['payout' => $refusal->getMessage()]);
        }

        return redirect()->route('admin.payouts.index')->with('status', $done);
    }
}
