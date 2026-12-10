@php $step = 2; @endphp
@include('install.head')

<form method="POST" action="/install/setup" autocomplete="off" onsubmit="var b=document.getElementById('go');b.disabled=true;b.textContent='Installing… please wait';">
  @csrf

  @if ($errors->has('install'))
    <div class="alert"><b>Installation stopped.</b> {{ $errors->first('install') }}</div>
  @elseif ($errors->any())
    <div class="alert">Please fix the highlighted fields.</div>
  @endif

  <div class="card">
    <h2>1. Your site</h2>
    <label for="app_name">Site name</label>
    <input id="app_name" name="app_name" value="{{ old('app_name', 'DevNotes') }}" required>
    @if ($errors->has('app_name'))<div class="err">{{ $errors->first('app_name') }}</div>@endif

    <label for="app_url">Site address (URL)</label>
    <input id="app_url" name="app_url" value="{{ old('app_url', $defaultUrl) }}" placeholder="https://example.com" required>
    <p class="muted">The address people will type in the browser, with https:// if you have SSL.</p>
    @if ($errors->has('app_url'))<div class="err">{{ $errors->first('app_url') }}</div>@endif
  </div>

  <div class="card">
    <h2>2. Database</h2>
    <label for="db_driver">Database type</label>
    <select id="db_driver" name="db_driver" onchange="document.getElementById('mysqlBox').style.display=this.value==='mysql'?'block':'none'">
      <option value="mysql" @selected(old('db_driver', 'mysql') === 'mysql')>MySQL / MariaDB (recommended for cPanel)</option>
      <option value="sqlite" @selected(old('db_driver') === 'sqlite')>SQLite (no setup, small sites only)</option>
    </select>

    <div id="mysqlBox" style="display:{{ old('db_driver', 'mysql') === 'mysql' ? 'block' : 'none' }}">
      <p class="muted" style="margin-top:10px">In cPanel open <b>MySQL® Databases</b>: create a database, create a user, and add the user to the database with all privileges. Then enter the details here (cPanel adds a prefix like <code>cpuser_</code> to names).</p>
      <div class="row">
        <div>
          <label for="db_host">Database host</label>
          <input id="db_host" name="db_host" value="{{ old('db_host', 'localhost') }}">
          @if ($errors->has('db_host'))<div class="err">{{ $errors->first('db_host') }}</div>@endif
        </div>
        <div>
          <label for="db_port">Port</label>
          <input id="db_port" name="db_port" value="{{ old('db_port', '3306') }}">
        </div>
      </div>
      <label for="db_database">Database name</label>
      <input id="db_database" name="db_database" value="{{ old('db_database') }}">
      @if ($errors->has('db_database'))<div class="err">{{ $errors->first('db_database') }}</div>@endif
      <div class="row">
        <div>
          <label for="db_username">Database user</label>
          <input id="db_username" name="db_username" value="{{ old('db_username') }}">
          @if ($errors->has('db_username'))<div class="err">{{ $errors->first('db_username') }}</div>@endif
        </div>
        <div>
          <label for="db_password">Database password</label>
          <input id="db_password" name="db_password" type="password" autocomplete="new-password">
        </div>
      </div>
    </div>
    <div class="note">The database must be <b>empty</b>. The installer creates all tables for you.</div>
  </div>

  <div class="card">
    <h2>3. Administrator account</h2>
    <p class="muted">This is the owner login for the admin area.</p>
    <label for="admin_name">Your name</label>
    <input id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required>
    @if ($errors->has('admin_name'))<div class="err">{{ $errors->first('admin_name') }}</div>@endif
    <label for="admin_email">Email</label>
    <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required>
    @if ($errors->has('admin_email'))<div class="err">{{ $errors->first('admin_email') }}</div>@endif
    <div class="row">
      <div>
        <label for="admin_password">Password (8+ characters)</label>
        <input id="admin_password" name="admin_password" type="password" autocomplete="new-password" required>
        @if ($errors->has('admin_password'))<div class="err">{{ $errors->first('admin_password') }}</div>@endif
      </div>
      <div>
        <label for="admin_password_confirmation">Repeat password</label>
        <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" autocomplete="new-password" required>
      </div>
    </div>
  </div>

  <div class="card">
    <details {{ old('mail_host') ? 'open' : '' }}>
      <summary>4. Email (optional, needed for “forgot password” emails)</summary>
      <p class="muted" style="margin-top:10px">Create a mailbox in cPanel under <b>Email Accounts</b> and use its details. You can skip this and add it later in the <code>.env</code> file.</p>
      <div class="row">
        <div><label for="mail_host">SMTP host</label><input id="mail_host" name="mail_host" value="{{ old('mail_host') }}" placeholder="mail.example.com"></div>
        <div><label for="mail_port">SMTP port</label><input id="mail_port" name="mail_port" value="{{ old('mail_port', '587') }}"></div>
      </div>
      <div class="row">
        <div><label for="mail_username">SMTP username</label><input id="mail_username" name="mail_username" value="{{ old('mail_username') }}" placeholder="no-reply@example.com"></div>
        <div><label for="mail_password">SMTP password</label><input id="mail_password" name="mail_password" type="password" autocomplete="new-password"></div>
      </div>
      <div class="row">
        <div>
          <label for="mail_encryption">Encryption</label>
          <select id="mail_encryption" name="mail_encryption">
            <option value="tls" @selected(old('mail_encryption', 'tls') === 'tls')>TLS (port 587)</option>
            <option value="ssl" @selected(old('mail_encryption') === 'ssl')>SSL (port 465)</option>
          </select>
        </div>
        <div><label for="mail_from">“From” email</label><input id="mail_from" name="mail_from" type="email" value="{{ old('mail_from') }}" placeholder="no-reply@example.com"></div>
      </div>
    </details>
  </div>

  <div class="actions">
    <a class="btn ghost" href="/install">← Back</a>
    <button class="btn" type="submit" id="go">Install now</button>
  </div>
</form>

@include('install.foot')
