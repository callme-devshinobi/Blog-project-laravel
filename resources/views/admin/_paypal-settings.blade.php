@php
    $cfg = config('services.paypal');
    $hasSecret = \App\Support\PaypalSettings::hasSecret();
    $webhookUrl = url('/webhooks/paypal');
@endphp
    <style>
        .pp-wrap{max-width:720px}
        .pp-box{background:var(--card,#fff);border:1px solid var(--border,#e8e9f2);border-radius:12px;padding:22px;margin-bottom:24px}
        .pp-box h2{font-size:1.1rem;font-weight:800;margin-bottom:6px}
        .pp-muted{color:var(--text-muted,#63667a);font-size:.85rem}
        .pp-row{display:flex;flex-direction:column;gap:6px;margin-bottom:16px}
        .pp-row label{font-weight:700;font-size:.85rem}
        .pp-row input,.pp-row select{padding:10px 12px;border:1px solid var(--border,#d6d8e6);border-radius:8px;background:transparent;color:inherit;font:inherit}
        .pp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px}
        .pp-btn{background:#6c63ff;color:#fff;border:0;padding:10px 20px;border-radius:10px;font-weight:700;cursor:pointer}
        .pp-btn.alt{background:transparent;color:inherit;border:1px solid var(--border,#d6d8e6)}
        .pp-alert{padding:12px 16px;border-radius:10px;margin-bottom:18px;font-size:.9rem}
        .pp-ok{background:#d1f5df;color:#146c2e}.pp-err{background:#fde2e2;color:#9b1c1c}
        .pp-code{background:rgba(127,127,127,.12);padding:3px 8px;border-radius:6px;font-size:.85rem;word-break:break-all}
    </style>

    <div class="pp-wrap">
        @if (session('success'))<div class="pp-alert pp-ok">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="pp-alert pp-err">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="pp-alert pp-err">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('admin.paypal.update') }}" class="pp-box">
            @csrf
            <h2>Paypal Settings</h2>
            <p class="pp-muted" style="margin-bottom:16px">
                Lets customers outside Paystack's reach pay for Pro. One payment buys the number of months below;
                customers are emailed before it runs out.
            </p>

            <div class="pp-row">
                <label><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $cfg['enabled'])) style="width:auto"> Enable PayPal checkout</label>
            </div>

            <div class="pp-row">
                <label>Mode</label>
                <select name="mode">
                    <option value="sandbox" @selected(old('mode', $cfg['mode']) === 'sandbox')>Sandbox (testing, no real money)</option>
                    <option value="live" @selected(old('mode', $cfg['mode']) === 'live')>Live</option>
                </select>
            </div>

            <div class="pp-row">
                <label>Client ID</label>
                <input type="text" name="client_id" value="{{ old('client_id', $cfg['client_id']) }}" autocomplete="off">
            </div>

            <div class="pp-row">
                <label>Secret</label>
                <input type="password" name="secret" placeholder="{{ $hasSecret ? '•••••••• saved. Leave blank to keep it' : 'Paste the secret' }}" autocomplete="new-password">
            </div>

            <div class="pp-row">
                <label>Webhook ID</label>
                <input type="text" name="webhook_id" value="{{ old('webhook_id', $cfg['webhook_id']) }}" autocomplete="off">
                <span class="pp-muted">In PayPal, add a webhook for <b>Payment capture completed</b> pointing to
                    <span class="pp-code">{{ $webhookUrl }}</span> and paste its ID here.</span>
            </div>

            <div class="pp-grid">
                <div class="pp-row"><label>Price</label><input type="number" step="0.01" name="price" value="{{ old('price', $cfg['price']) }}"></div>
                <div class="pp-row"><label>Currency</label><input type="text" name="currency" maxlength="3" value="{{ old('currency', $cfg['currency']) }}"></div>
                <div class="pp-row"><label>Months per payment</label><input type="number" name="months" min="1" max="12" value="{{ old('months', $cfg['months']) }}"></div>
            </div>

            <button class="pp-btn" type="submit">Save settings</button>
        </form>

        <form method="POST" action="{{ route('admin.paypal.test') }}" class="pp-box">
            @csrf
            <h2>Test connection</h2>
            <p class="pp-muted" style="margin-bottom:12px">Save first, then check that PayPal accepts your keys. Nothing is charged.</p>
            <button class="pp-btn alt" type="submit">Test PayPal connection</button>
        </form>
    </div>
