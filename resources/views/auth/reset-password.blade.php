<x-layout>
    <div class="auth-page">
      <div class="auth-card">
        <h1>Choose a new password</h1>
        <p class="subtitle">Pick a password you don't use anywhere else.</p>
  
        @if ($errors->any())
          <div class="alert" role="alert">
            <b>Please fix the following:</b>
            <ul>
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif
  
        <form action="{{ route('password.update') }}" method="POST">
          @csrf
          <input type="hidden" name="token" value="{{ $token }}">
  
          <div class="field">
            <label for="email">Email address</label>
            <div class="input-wrap">
              <span class="lead-icon">✉</span>
              <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
            </div>
          </div>
  
          <div class="field">
            <label for="password">New password <i>*</i></label>
            <div class="input-wrap">
              <span class="lead-icon">🔒</span>
              <input type="password" id="password" name="password" placeholder="••••••••"
                     class="@error('password') invalid @enderror" required minlength="8" autofocus>
              <button type="button" class="toggle-pass" data-target="password" aria-label="Show password">👁</button>
            </div>
            <p class="hint">At least 8 characters.</p>
          </div>
  
          <div class="field">
            <label for="password_confirmation">Confirm new password <i>*</i></label>
            <div class="input-wrap">
              <span class="lead-icon">🔒</span>
              <input type="password" id="password_confirmation" name="password_confirmation" placeholder="••••••••" required>
              <button type="button" class="toggle-pass" data-target="password_confirmation" aria-label="Show password">👁</button>
            </div>
          </div>
  
          <button type="submit" class="btn btn-primary">Change password →</button>
        </form>
  
        <p class="switch-auth"><a href="{{ route('login') }}">← Back to log in</a></p>
      </div>
    </div>
  
    <script>
      document.querySelectorAll('.toggle-pass').forEach(btn => {
        btn.addEventListener('click', () => {
          const input = document.getElementById(btn.dataset.target);
          input.type = input.type === 'password' ? 'text' : 'password';
          btn.textContent = input.type === 'password' ? '👁' : '🙈';
        });
      });
    </script>
  </x-layout>