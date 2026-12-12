<?php

namespace App\Http\Controllers;

use App\Models\PaypalPayment;
use App\Support\PayPal;
use Illuminate\Http\Request;

class PaypalController extends Controller
{
    private function back(): string
    {
        return config('services.paypal.redirect', '/billing');
    }

    public function checkout(Request $request, PayPal $paypal)
    {
        abort_unless($paypal->enabled(), 404);

        if ($paypal->blockedFor($request->user())) {
            return redirect($this->back())->with('error', 'You already have an automatically renewing Pro subscription.');
        }

        try {
            $url = $paypal->startCheckout(
                $request->user(),
                route('billing.paypal.complete'),
                route('billing.paypal.cancel'),
            );
        } catch (\Throwable $e) {
            report($e);

            return redirect($this->back())->with('error', 'Could not start the PayPal checkout. Please try again.');
        }

        return redirect()->away($url);
    }

    public function complete(Request $request, PayPal $paypal)
    {
        abort_unless($paypal->enabled(), 404);

        $payment = PaypalPayment::where('order_id', (string) $request->query('token'))
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        try {
            $payment = $paypal->settle($payment);
        } catch (\Throwable $e) {
            report($e);

            return redirect($this->back())->with('error',
                'Your payment is being processed. If Pro is not active in a few minutes, contact support.');
        }

        return match ($payment->status) {
            'granted' => redirect($this->back())->with('success', 'Payment received. Pro is now active.'),
            'failed' => redirect($this->back())->with('error', 'We could not verify that payment. Contact support.'),
            default => redirect($this->back())->with('error', 'The PayPal payment was not completed.'),
        };
    }

    public function cancel()
    {
        return redirect($this->back())->with('error', 'PayPal checkout was cancelled. You have not been charged.');
    }
}
