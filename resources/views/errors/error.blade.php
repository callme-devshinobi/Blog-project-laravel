@php
    /*
     * One page for every error (except 404, which keeps its own page).
     * Fully standalone: no layout, database, session or Vite, so it still
     * renders when the database or the build is what broke.
     */
    $code = (isset($exception) && method_exists($exception, 'getStatusCode')) ? (int) $exception->getStatusCode() : (int) ($code ?? 500);

    $messages = [
        400 => ['Bad request', 'The server could not understand that request. Please go back and try again.'],
        401 => ['Please sign in', 'You need to be signed in to see this page.'],
        402 => ['Payment required', 'This content needs an active payment or plan.'],
        403 => ['Access denied', 'You don’t have permission to open this page.'],
        404 => ['Page not found', 'The page you’re looking for doesn’t exist or has moved.'],
        405 => ['Method not allowed', 'That action isn’t allowed on this page. Please go back and try again.'],
        408 => ['Request timed out', 'The request took too long. Please try again.'],
        413 => ['File too large', 'What you tried to upload is bigger than the server allows.'],
        414 => ['Address too long', 'The web address you used is too long.'],
        419 => ['Page expired', 'Your session timed out for security. Reload the page and try again.'],
        422 => ['We couldn’t process that', 'Some of the information sent wasn’t valid. Please go back and check it.'],
        429 => ['Too many requests', 'You’re going a little fast. Wait a minute, then try again.'],
        500 => ['Something went wrong', 'An unexpected error happened on our side. It’s not you, and we’ve logged it.'],
        501 => ['Not available', 'This feature isn’t available on this server.'],
        502 => ['Bad gateway', 'The server got a bad response while loading this page. Please try again shortly.'],
        503 => ['Be right back', 'We’re doing some maintenance or the site is very busy. Please try again in a few minutes.'],
        504 => ['Server timed out', 'The server took too long to respond. Please try again shortly.'],
    ];

    [$title, $message] = $messages[$code] ?? ($code >= 500
        ? ['Something went wrong', 'An unexpected error happened on our side. Please try again shortly.']
        : ['Something went wrong', 'We couldn’t complete that request. Please go back and try again.']);

    $retry     = in_array($code, [408, 419, 429, 500, 502, 503, 504], true);
    $needLogin = $code === 401;
    $detail    = (config('app.debug') && isset($exception) && method_exists($exception, 'getMessage')) ? trim((string) $exception->getMessage()) : '';
    $siteName  = config('app.name', 'DevNotes');
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>{{ $code }} · {{ $title }} · {{ $siteName }}</title>
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('theme');
        var t = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme', t);
      } catch (e) { document.documentElement.setAttribute('data-theme', 'light'); }
    })();
  </script>
  <style>
    :root{--bg:#f6f7fb;--card:#fff;--text:#191a2e;--muted:#63667a;--border:#e1e3ee;--accent:#6c63ff;--accent-d:#5a52e0;color-scheme:light}
    [data-theme="dark"]{--bg:#0c0c16;--card:#151526;--text:#ecedf7;--muted:#a1a4bb;--border:#2a2b44;color-scheme:dark}
    *{box-sizing:border-box;margin:0;padding:0}
    html,body{min-height:100%}
    body{min-height:100vh;min-height:100dvh;display:flex;align-items:center;justify-content:center;padding:24px;background:var(--bg);color:var(--text);
      font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;line-height:1.6;overflow-x:hidden;
      background-image:radial-gradient(700px 360px at 85% -5%,rgba(108,99,255,.16),transparent 60%),radial-gradient(600px 320px at 5% 105%,rgba(108,99,255,.10),transparent 60%)}
    .box{width:100%;max-width:520px;text-align:center}
    .code{font-size:clamp(5rem,22vw,8.5rem);font-weight:900;letter-spacing:-.04em;line-height:1;
      background:linear-gradient(135deg,var(--accent),#a79bff);-webkit-background-clip:text;background-clip:text;color:transparent}
    h1{font-size:clamp(1.5rem,5vw,2rem);font-weight:800;letter-spacing:-.02em;margin:10px 0 10px}
    p{color:var(--muted);font-size:1.02rem}
    .actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:28px}
    .btn{display:inline-flex;align-items:center;justify-content:center;padding:12px 24px;border-radius:10px;font-weight:700;font-size:.95rem;text-decoration:none;cursor:pointer;font-family:inherit;border:1px solid var(--border);background:transparent;color:var(--text)}
    .btn:hover{border-color:var(--accent);color:var(--accent)}
    .btn.primary{background:var(--accent);border-color:var(--accent);color:#fff}
    .btn.primary:hover{background:var(--accent-d);border-color:var(--accent-d);color:#fff}
    .debug{margin-top:26px;text-align:left;background:var(--card);border:1px solid var(--border);border-radius:10px;padding:12px 14px;font:.8rem/1.5 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;color:var(--muted);word-break:break-word}
    .brand{margin-top:34px;font-size:.8rem;color:var(--muted)}
  </style>
</head>
<body>
  <main class="box" role="main">
    <div class="code" aria-hidden="true">{{ $code }}</div>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>

    <div class="actions">
      @if ($retry)
        <button type="button" class="btn primary" onclick="location.reload()">Try again</button>
        <a class="btn" href="{{ url('/') }}">Go to homepage</a>
      @elseif ($needLogin)
        <a class="btn primary" href="{{ url('/login') }}">Sign in</a>
        <a class="btn" href="{{ url('/') }}">Go to homepage</a>
      @else
        <a class="btn primary" href="{{ url('/') }}">Go to homepage</a>
        <button type="button" class="btn" onclick="if (history.length > 1) { history.back(); } else { location.href='{{ url('/') }}'; }">Go back</button>
      @endif
    </div>

    @if ($detail !== '')
      <div class="debug"><b>Debug:</b> {{ $detail }}</div>
    @endif

    <div class="brand">{{ $siteName }}</div>
  </main>
</body>
</html>
