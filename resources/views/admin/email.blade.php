<x-admin-layout>
    <style>
        .ml-wrap{max-width:720px}
        .ml-box{background:var(--card,#fff);border:1px solid var(--border,#e8e9f2);border-radius:12px;padding:22px;margin-bottom:24px}
        .ml-box h2{font-size:1.1rem;font-weight:800;margin-bottom:6px}
        .ml-muted{color:var(--text-muted,#63667a);font-size:.85rem}
        .ml-row{display:flex;flex-direction:column;gap:6px;margin-bottom:16px}
        .ml-row label{font-weight:700;font-size:.85rem}
        .ml-row input,.ml-row select{padding:10px 12px;border:1px solid var(--border,#d6d8e6);border-radius:8px;background:transparent;color:inherit;font:inherit}
        .ml-grid{display:grid;grid-template-columns:2fr 1fr 1fr;gap:14px}
        @media(max-width:600px){.ml-grid{grid-template-columns:1fr}}
        .ml-btn{background:#6c63ff;color:#fff;border:0;padding:10px 20px;border-radius:10px;font-weight:700;cursor:pointer}
        .ml-btn.alt{background:transparent;color:inherit;border:1px solid var(--border,#d6d8e6)}
        .ml-alert{padding:12px 16px;border-radius:10px;margin-bottom:18px;font-size:.9rem;word-break:break-word}
        .ml-ok{background:#d1f5df;color:#146c2e}.ml-err{background:#fde2e2;color:#9b1c1c}
    </style>

    <div class="ml-wrap">
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:18px">Email settings</h1>

        @if (in_array(config('mail.default'), ['log', 'array'], true))
            <div class="ml-alert ml-err">
                Emails are <b>not being sent</b> yet. They are only written to the log file.
                Save your SMTP details below and send a test email.
            </div>
        @endif
        @if (session('success'))<div class="ml-alert ml-ok">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="ml-alert ml-err">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="ml-alert ml-err">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('admin.email.update') }}" class="ml-box">
            @csrf
            <h2>SMTP server</h2>
            <p class="ml-muted" style="margin-bottom:16px">
                Used for contact-form messages, password resets and Pro reminders. Get these details from your
                email provider or from cPanel &rarr; Email Accounts &rarr; Connect Devices.
            </p>

            <div class="ml-grid">
                <div class="ml-row"><label>Host</label><input type="text" name="host" value="{{ old('host', $v['host']) }}" placeholder="mail.yourdomain.com" required></div>
                <div class="ml-row"><label>Port</label><input type="number" name="port" value="{{ old('port', $v['port']) }}" required></div>
                <div class="ml-row"><label>Security</label>
                    <select name="encryption">
                        <option value="tls" @selected(old('encryption', $v['encryption']) === 'tls')>STARTTLS (587)</option>
                        <option value="ssl" @selected(old('encryption', $v['encryption']) === 'ssl')>SSL/TLS (465)</option>
                    </select>
                </div>
            </div>

            <div class="ml-row"><label>Username</label><input type="text" name="username" value="{{ old('username', $v['username']) }}" autocomplete="off"></div>
            <div class="ml-row"><label>Password</label>
                <input type="password" name="password" autocomplete="new-password"
                       placeholder="{{ $hasPassword ? '•••••••• saved. Leave blank to keep it' : 'SMTP password' }}">
            </div>

            <div class="ml-grid" style="grid-template-columns:1fr 1fr">
                <div class="ml-row"><label>Send emails from</label><input type="email" name="from_address" value="{{ old('from_address', $v['from_address']) }}" required>
                    <span class="ml-muted">Use an address on your own domain, such as no-reply@yourdomain.com.</span></div>
                <div class="ml-row"><label>From name</label><input type="text" name="from_name" value="{{ old('from_name', $v['from_name']) }}" required></div>
            </div>

            <h2 style="margin-top:8px">Main-site contact form</h2>
            <div class="ml-row">
                <label>Send messages to</label>
                <input type="email" name="contact_recipient" value="{{ old('contact_recipient', $v['contact_recipient']) }}" placeholder="Leave empty to use the first admin's email">
                <span class="ml-muted">Messages from a blogger's own contact page always go to that blogger's account email.</span>
            </div>

            <button class="ml-btn" type="submit">Save settings</button>
        </form>

        <form method="POST" action="{{ route('admin.email.test') }}" class="ml-box">
            @csrf
            <h2>Send a test email</h2>
            <p class="ml-muted" style="margin-bottom:12px">Save first. A test message is sent to your own account email.</p>
            <button class="ml-btn alt" type="submit">Send test email</button>
        </form>
    </div>
</x-admin-layout>
