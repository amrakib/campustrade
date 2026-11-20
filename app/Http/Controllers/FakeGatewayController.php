<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\View\View;

/** F7: local stand-in for the SSLCommerz pay page. Only exists while the fake driver is on. */
class FakeGatewayController extends Controller
{
    public function show(Payment $payment): View
    {
        abort_unless(config('services.sslcommerz.driver') === 'fake', 404);

        return view('payments.fake', ['payment' => $payment]);
    }
}
