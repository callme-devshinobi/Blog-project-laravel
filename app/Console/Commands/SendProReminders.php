<?php

namespace App\Console\Commands;

use App\Mail\ProExpiringMail;
use App\Models\Subscription;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class SendProReminders extends Command
{
    protected $signature = 'devnotes:pro-reminders';

    protected $description = 'Email customers 3 days and 1 day before a non-renewing Pro plan ends, and expire finished PayPal plans';

    public function handle(): int
    {
        // 1) Close PayPal plans whose paid time has run out
        Subscription::where('provider', 'paypal')
            ->where('status', 'active')
            ->where('current_period_end', '<=', now())
            ->update(['status' => 'expired']);

        // 2) Remind plans that will not renew by themselves (PayPal, or a cancelled Paystack plan)
        $subs = Subscription::with('user')
            ->where('cancel_at_period_end', true)
            ->whereIn('status', ['active', 'canceled'])
            ->where('current_period_end', '>', now())
            ->where('current_period_end', '<=', now()->addDays(3))
            ->get();

        $sent = 0;
        foreach ($subs as $sub) {
            if (! $sub->user || ! $sub->user->email) {
                continue;
            }

            $end = Carbon::parse($sub->current_period_end);
            $stage = now()->diffInHours($end, false) <= 24 ? 1 : 3;
            $key = $end->format('Y-m-d').':'.$stage;

            if ($sub->last_reminder === $key) {
                continue;
            }

            try {
                Mail::to($sub->user->email)->send(
                    new ProExpiringMail($sub->user, $end, url(config('services.paypal.redirect', '/billing')))
                );
                $sub->forceFill(['last_reminder' => $key])->save();
                $sent++;
            } catch (\Throwable $e) {
                report($e);   // try again on the next run
            }
        }

        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
