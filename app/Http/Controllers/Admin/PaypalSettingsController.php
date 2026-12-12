<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\PayPal;
use App\Support\PaypalSettings;
use Illuminate\Http\Request;

class PaypalSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.paypal', [
            'cfg' => config('services.paypal'),
            'hasSecret' => PaypalSettings::hasSecret(),
            'webhookUrl' => url('/webhooks/paypal'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:sandbox,live'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'secret' => ['nullable', 'string', 'max:255'],
            'webhook_id' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0.5', 'max:100000'],
            'currency' => ['required', 'regex:/^[A-Za-z]{3}$/'],
            'months' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $data['enabled'] = $request->boolean('enabled') ? '1' : '0';
        $data['currency'] = strtoupper($data['currency']);
        $data['price'] = number_format((float) $data['price'], 2, '.', '');
        foreach (['client_id', 'webhook_id'] as $k) {
            $data[$k] = trim((string) ($data[$k] ?? ''));
        }

        PaypalSettings::save($data);

        return back()->with('success', 'PayPal settings saved.');
    }

    public function test(PayPal $paypal)
    {
        $r = $paypal->checkSetup();

        return back()->with($r['ok'] ? 'success' : 'error', $r['message']);
    }
}
