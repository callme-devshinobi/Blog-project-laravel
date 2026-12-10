@php $step = 3; @endphp
@include('install.head')

<div class="card">
  <h1>🎉 Installation complete</h1>
  <p class="muted" style="margin-bottom:14px">Your site is ready. Sign in with <b>{{ $adminEmail }}</b> and the password you just chose.</p>

  <div class="check"><span class="ic ok">✓</span><span>Database tables created</span></div>
  <div class="check"><span class="ic ok">✓</span><span>Administrator account created</span></div>
  <div class="check"><span class="ic ok">✓</span><span>Settings saved to the <code>.env</code> file</span></div>
  <div class="check"><span class="ic ok">✓</span><span>Installer locked (it can no longer be opened)</span></div>
  <div class="check">
    <span class="ic {{ $linked ? 'ok' : 'warn' }}">{{ $linked ? '✓' : '!' }}</span>
    <span>Uploaded files link
      @if (! $linked)<span class="hint">Could not create <code>public/storage</code>. In cPanel Terminal run <code>php artisan storage:link</code>, or ask your host to enable symlink().</span>@endif
    </span>
  </div>
  @unless ($mailSet)
    <div class="check"><span class="ic warn">!</span><span>Email not set up<span class="hint">Password-reset emails are written to the log until you add SMTP details to <code>.env</code> (MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD).</span></span></div>
  @endunless

  <div class="note"><b>Next:</b> open the admin area, then go to <b>Plan &amp; billing</b> to add your payment keys, and <b>General settings</b> to set your logo and colours.</div>

  <div class="actions">
    <a class="btn" href="{{ $appUrl }}/login">Sign in →</a>
    <a class="btn ghost" href="{{ $appUrl }}">View site</a>
  </div>
</div>

@include('install.foot')
