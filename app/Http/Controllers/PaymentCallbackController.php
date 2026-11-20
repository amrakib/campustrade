<?php

namespace App\Http\Controllers;

use App\Services\PaymentCallbackService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** F7: the gateway's browser redirects and server-to-server IPN. Stateless: no session, no cookies. */
class PaymentCallbackController extends Controller
{
    public function __construct(private readonly PaymentCallbackService $callbacks) {}

    public function success(Request $request): RedirectResponse
    {
        return $this->finish($request, 'success');
    }

    public function fail(Request $request): RedirectResponse
    {
        return $this->finish($request, 'fail');
    }

    public function cancel(Request $request): RedirectResponse
    {
        return $this->finish($request, 'cancel');
    }

    public function ipn(Request $request): Response
    {
        $this->callbacks->handle(
            (string) $request->input('tran_id'),
            $request->input('status') === 'VALID' ? 'success' : 'fail',
            $request->all(),
        );

        return response('OK');
    }

    private function finish(Request $request, string $outcome): RedirectResponse
    {
        $payment = $this->callbacks->handle((string) $request->input('tran_id'), $outcome, $request->all());

        return $payment
            ? redirect()->route('checkout.result', $payment->tran_id, 303)
            : redirect()->route('home');
    }
}
