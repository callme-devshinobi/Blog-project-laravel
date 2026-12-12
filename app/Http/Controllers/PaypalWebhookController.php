<?php

namespace App\Http\Controllers;

use App\Models\PaypalPayment;
use App\Support\PayPal;
use Illuminate\Http\Request;

/** Backup path: confirms payments even if the buyer closes the tab before returning. */
class PaypalWebhookController extends Controller
{
    public function __invoke(Request $request, PayPal $paypal)
    {
        $raw = $request->getContent();

        if (! $paypal->verifyWebhook($request->headers->all(), $raw)) {
            return response('invalid signature', 400);
        }

        $event = json_decode($raw, true) ?: [];

        if (($event['event_type'] ?? '') === 'PAYMENT.CAPTURE.COMPLETED') {
            $orderId = $event['resource']['supplementary_data']['related_ids']['order_id'] ?? null;
            $payment = $orderId ? PaypalPayment::where('order_id', $orderId)->first() : null;

            if ($payment) {
                try {
                    $paypal->settle($payment);
                } catch (\Throwable $e) {
                    report($e);

                    return response('retry', 500); // PayPal will retry later
                }
            }
        }

        return response('ok');
    }
}
