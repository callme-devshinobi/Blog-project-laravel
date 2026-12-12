<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\PaypalPayment;
use App\Models\Subscription;
use Illuminate\Support\Carbon;

/**
 * Turns a verified PayPal payment into Pro time, using the same Subscription and
 * Payment tables as Paystack. A PayPal payment is one-off, so the subscription row
 * is marked cancel_at_period_end (Pro until the paid date, no auto-renewal).
 */
class ProGrant
{
    public static function grant(PaypalPayment $p): void
    {
        $user = $p->user;

        // Extend the current PayPal period if there is one, otherwise start a new one
        $sub = Subscription::where('user_id', $user->id)
            ->where('provider', 'paypal')
            ->where('status', 'active')
            ->where('current_period_end', '>', now())
            ->latest('id')->first();

        $base = $sub ? Carbon::parse($sub->current_period_end) : now();
        $end = $base->copy()->addMonths($p->months);

        $sub ??= new Subscription();
        $sub->forceFill([
            'user_id' => $user->id,
            'plan' => 'pro',
            'provider' => 'paypal',
            'status' => 'active',
            'current_period_end' => $end,
            'cancel_at_period_end' => true,
            'canceled_at' => null,
            'last_reminder' => null,
            'note' => 'Paid with PayPal. Does not renew automatically.',
        ])->save();

        $payment = Payment::firstOrNew(['provider' => 'paypal', 'reference' => (string) $p->capture_id]);
        $firstTime = $payment->status !== 'success';

        $payment->fill([
            'user_id' => $user->id,
            'amount' => (int) round(((float) $p->amount) * 100),   // minor units, same as Paystack
            'currency' => $p->currency,
            'status' => 'success',
            'paid_at' => now(),
        ])->save();
        $payment->forceFill(['subscription_id' => $sub->id])->save();

        if ($firstTime) {
            ActivityLog::record(
                'subscription.payment',
                'PayPal payment of '.$payment->formatted_amount.' received from '.$user->name,
                $payment
            );
        }
    }
}
