<x-layout>
    <div class="auth-page">
      <div class="auth-card">
        <h1>Forgot your password?</h1>
        <p class="subtitle">Enter your email address and we'll send you a link to choose a new one.</p>
  
        @if (session('status'))
          <div class="alert alert-ok" role="status">{{ session('status') }}</div>
        @endif
  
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
  
        <form action="{{ route('password.email') }}" method="POST">
          @csrf
  
          <div class="field">
            <label for="email">Email address <i>*</i></label>
            <div class="input-wrap">
              <span class="lead-icon">✉</span>
              <input type="email" id="email" name="email" placeholder="you@example.com"
                     value="{{ old('email') }}" class="@error('email') invalid @enderror" required autofocus>
            </div>
          </div>
  
          <button type="submit" class="btn btn-primary">Send reset link →</button>
        </form>
  
        <p class="switch-auth">Remembered it? <a href="{{ route('login') }}">Log in</a></p>
        <a href="/" class="back-home">← Back to the blog</a>
      </div>
    </div>
  </x-layout>