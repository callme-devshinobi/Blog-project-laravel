<?php

namespace App\Support;

use App\Models\PaypalPayment;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayPal
{
    public function enabled(): bool
    {
        return (bool) config('services.paypal.enabled')
            && config('services.paypal.client_id')
            && config('services.paypal.secret');
    }

    /** True when the buyer already has a Paystack subscription that renews by itself (avoid double billing). */
    public function blockedFor(User $user): bool
    {
        return $user->subscriptions()
            ->where('provider', 'paystack')
            ->where('status', 'active')
            ->where('cancel_at_period_end', false)
            ->where('current_period_end', '>', now())
            ->exists();
    }

    /** Used by the admin "Test connection" button. Never returns the secret. */
    public function checkSetup(): array
    {
        Cache::forget('paypal_token_'.config('services.paypal.mode').'_'.substr(md5((string) config('services.paypal.client_id')), 0, 8));

        if (! config('services.paypal.client_id') || ! config('services.paypal.secret')) {
            return ['ok' => false, 'message' => 'Client ID and Secret are not saved yet.'];
        }

        try {
            $this->token();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'PayPal rejected these keys. Check they are for the '.config('services.paypal.mode').' mode.'];
        }

        return ['ok' => true, 'message' => 'Connected to PayPal ('.config('services.paypal.mode').' mode).'];
    }

    private function base(): string
    {
        return config('services.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function token(): string
    {
        $key = 'paypal_token_'.config('services.paypal.mode').'_'.substr(md5((string) config('services.paypal.client_id')), 0, 8);

        return Cache::remember($key, 3000, function () {
            $res = Http::asForm()
                ->withBasicAuth(config('services.paypal.client_id'), config('services.paypal.secret'))
                ->timeout(20)
                ->post($this->base().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

            $res->throw();

            return (string) $res->json('access_token');
        });
    }

    private function api(): PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->timeout(25);
    }

    public function price(): string
    {
        return number_format((float) config('services.paypal.price', 5), 2, '.', '');
    }

    public function currency(): string
    {
        return strtoupper((string) config('services.paypal.currency', 'USD'));
    }

    public function months(): int
    {
        return max(1, (int) config('services.paypal.months', 1));
    }

    /** Create a PayPal order and the local record. Returns the URL to send the buyer to. */
    public function startCheckout(User $user, string $returnUrl, string $cancelUrl): string
    {
        $amount = $this->price();
        $currency = $this->currency();

        $res = $this->api()
            ->withHeaders(['PayPal-Request-Id' => (string) \Illuminate\Support\Str::uuid()])
            ->post($this->base().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'custom_id' => (string) $user->id,
                    'description' => config('app.name').' Pro ('.$this->months().' month)',
                    'amount' => ['currency_code' => $currency, 'value' => $amount],
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'brand_name' => config('app.name'),
                    'user_action' => 'PAY_NOW',
                    'shipping_preference' => 'NO_SHIPPING',
                    'return_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                ]]],
            ]);
        $res->throw();

        $links = collect($res->json('links', []));
        $url = $links->firstWhere('rel', 'payer-action')['href']
            ?? $links->firstWhere('rel', 'approve')['href']
            ?? null;

        if (! $url) {
            throw new \RuntimeException('PayPal did not return an approval link.');
        }

        PaypalPayment::create([
            'user_id' => $user->id,
            'order_id' => $res->json('id'),
            'status' => 'created',
            'amount' => $amount,
            'currency' => $currency,
            'months' => $this->months(),
        ]);

        return $url;
    }

    private function getOrder(string $orderId): array
    {
        $res = $this->api()->get($this->base().'/v2/checkout/orders/'.$orderId);
        $res->throw();

        return $res->json();
    }

    private function captureOrder(string $orderId): array
    {
        $res = $this->api()
            ->withHeaders(['PayPal-Request-Id' => 'capture-'.$orderId])
            ->withBody('', 'application/json')
            ->post($this->base().'/v2/checkout/orders/'.$orderId.'/capture');

        // Already captured (e.g. webhook and return page raced): read it back instead.
        if ($res->status() === 422 && str_contains($res->body(), 'ORDER_ALREADY_CAPTURED')) {
            return $this->getOrder($orderId);
        }
        $res->throw();

        return $res->json();
    }

    /**
     * Idempotent. Safe to call from the return page AND the webhook.
     * Captures if the buyer approved, verifies, then grants Pro exactly once.
     */
    public function settle(PaypalPayment $payment): PaypalPayment
    {
        return DB::transaction(function () use ($payment) {
            $p = PaypalPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($p->status === 'granted' || $p->status === 'failed') {
                return $p;
            }

            if ($p->status === 'created') {
                $order = $this->getOrder($p->order_id);
                if (($order['status'] ?? '') === 'APPROVED') {
                    $order = $this->captureOrder($p->order_id);
                }
                if (($order['status'] ?? '') !== 'COMPLETED') {
                    return $p; // buyer has not paid (yet)
                }

                $unit = $order['purchase_units'][0] ?? [];
                $cap = $unit['payments']['captures'][0] ?? [];

                $valid = ($cap['status'] ?? '') === 'COMPLETED'
                    && ($cap['amount']['value'] ?? null) === $p->amount
                    && ($cap['amount']['currency_code'] ?? null) === $p->currency
                    && ($unit['custom_id'] ?? null) === (string) $p->user_id;

                if (! $valid) {
                    Log::warning('PayPal payment failed verification', ['order' => $p->order_id, 'capture' => $cap]);
                    $p->update(['status' => 'failed']);

                    return $p;
                }

                $p->update([
                    'status' => 'captured',
                    'capture_id' => $cap['id'] ?? null,
                    'payer_email' => $order['payer']['email_address'] ?? null,
                ]);
            }

            // status is now 'captured': money is taken, deliver Pro. A retry re-runs this
            // step if it fails, because the row is not 'granted' yet.
            ProGrant::grant($p);
            $p->update(['status' => 'granted', 'granted_at' => now()]);

            return $p;
        });
    }

    /** Verify a webhook call really came from PayPal. */
    public function verifyWebhook(array $headers, string $rawBody): bool
    {
        $webhookId = config('services.paypal.webhook_id');
        if (! $webhookId) {
            return false;
        }

        $h = fn (string $k) => $headers[strtolower($k)][0] ?? '';

        $body = '{"auth_algo":'.json_encode($h('paypal-auth-algo'))
            .',"cert_url":'.json_encode($h('paypal-cert-url'))
            .',"transmission_id":'.json_encode($h('paypal-transmission-id'))
            .',"transmission_sig":'.json_encode($h('paypal-transmission-sig'))
            .',"transmission_time":'.json_encode($h('paypal-transmission-time'))
            .',"webhook_id":'.json_encode($webhookId)
            .',"webhook_event":'.$rawBody.'}';

        $res = $this->api()->withBody($body, 'application/json')
            ->post($this->base().'/v1/notifications/verify-webhook-signature');

        return $res->ok() && $res->json('verification_status') === 'SUCCESS';
    }
}
