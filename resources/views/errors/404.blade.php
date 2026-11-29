@php
    $site   = config('devnotes.site.name', 'DevNotes');
    $brand  = \App\Support\SiteSettings::hex(config('devnotes.site.colors.brand'), '#6c63ff');
    $brand2 = \App\Support\SiteSettings::shade($brand, -0.12);
    $logo   = \App\Support\SiteSettings::logoUrl();

    // someone who lands on an address that isn't ours is sent to the main site instead
    $isOurs = in_array(request()->getHost(), config('devnotes.main_hosts', []), true) || app()->bound('customDomainBlog');
    $root   = $isOurs ? '' : rtrim((string) config('app.url'), '/');
    $prefix = $root . ($base ?? '');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="robots" content="noindex">
<title>404 – Page not found · {{ $site }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --bg-dark: #0b0d12;
    --text: #ffffff;
    --text-muted: #9aa3b0;
    --accent: {{ $brand }};
    --accent-dark: {{ $brand2 }};
    --card: #131722;
    --border: rgba(255,255,255,0.08);
  }
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: 'Inter', system-ui, sans-serif; color: var(--text);
    min-height: 100vh;
    min-height: 100dvh;                 /* new: the real visible height on phones */
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    padding: 48px 24px; text-align: center; position: relative;
    overflow-x: hidden;                 /* was "overflow: hidden": still clips the floating marks sideways, but lets the page scroll down */
    background:
      radial-gradient(800px 420px at 12% 8%, color-mix(in srgb, var(--accent) 20%, transparent), transparent 60%),
      radial-gradient(600px 340px at 88% 88%, color-mix(in srgb, var(--accent-dark) 14%, transparent), transparent 60%),
      var(--bg-dark);
  }

  /* floating question marks */
  .deco { position: absolute; color: var(--accent); font-weight: 800; opacity: 0.16; user-select: none; pointer-events: none; animation: float 7s ease-in-out infinite; }
  .d1 { top: 12%; left: 10%; font-size: 64px; animation-delay: 0s; }
  .d2 { top: 22%; right: 12%; font-size: 48px; animation-delay: 1.4s; }
  .d3 { bottom: 18%; left: 16%; font-size: 54px; animation-delay: 2.8s; }
  @keyframes float { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-16px); } }

  .logo {
    display: flex; align-items: center; gap: 10px; color: #fff; font-weight: 800; font-size: 21px;
    text-decoration: none; margin-bottom: 30px; position: relative; z-index: 2;
  }
  .logo-mark {
    width: 34px; height: 34px; border-radius: 9px;
    background: linear-gradient(135deg, var(--accent), var(--accent-dark));
    display: grid; place-items: center; font-size: 15px; color: #fff; font-weight: 800;
  }
  .logo img { height: 34px; width: auto; border-radius: 8px; display: block; }

  .code {
    font-size: clamp(72px, 14vw, 120px); font-weight: 800; letter-spacing: -0.04em; line-height: 1;
    background: linear-gradient(120deg, color-mix(in srgb, var(--accent) 60%, #fff), var(--accent) 55%, var(--accent-dark));
    -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
    position: relative; z-index: 2;
  }

  /* the picture has a white background, so it sits in a rounded white card on the dark page */
  .illus {
    width: min(460px, 82vw); margin: 18px auto 22px; display: block; position: relative; z-index: 2;
    background: #fff; border-radius: 28px;
    box-shadow: 0 24px 60px rgba(0,0,0,0.5);
    animation: rise .6s ease both;
  }
  @keyframes rise { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }

  h1 { font-size: clamp(21px, 3.4vw, 27px); font-weight: 800; letter-spacing: -0.01em; position: relative; z-index: 2; }
  .sub { color: var(--text-muted); font-size: 15.5px; max-width: 460px; margin: 12px auto 32px; position: relative; z-index: 2; }
  .sub b { color: #cbd2dd; }

  .actions { display: flex; gap: 14px; justify-content: center; flex-wrap: wrap; position: relative; z-index: 2; }
  .btn {
    padding: 13px 28px; border-radius: 10px; font-family: inherit; font-weight: 700; font-size: 14.5px;
    cursor: pointer; text-decoration: none; transition: background .2s, transform .2s, border-color .2s;
    display: inline-flex; align-items: center; gap: 8px;
  }
  .btn-primary { background: var(--accent); color: #fff; border: none; }
  .btn-primary:hover { background: var(--accent-dark); transform: translateY(-2px); }
  .btn-ghost { background: transparent; color: #cbd2dd; border: 1px solid rgba(255,255,255,0.22); }
  .btn-ghost:hover { border-color: #fff; color: #fff; transform: translateY(-2px); }

  .search { margin-top: 34px; width: min(420px, 100%); display: flex; position: relative; z-index: 2; }
  .search input {
    flex: 1; padding: 13px 100px 13px 44px; border-radius: 12px;
    border: 1px solid var(--border); background: var(--card); color: #fff;
    font-family: inherit; font-size: 14.5px; transition: border-color .2s, box-shadow .2s;
  }
  .search input::placeholder { color: #6b7280; }
  .search input:focus { outline: none; border-color: var(--accent); box-shadow: 0 0 0 4px color-mix(in srgb, var(--accent) 22%, transparent); }
  .search .s-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #6b7280; font-size: 16px; }
  .search button {
    position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
    background: var(--accent); color: #fff; border: none; cursor: pointer;
    padding: 8px 18px; border-radius: 9px; font-family: inherit; font-weight: 700; font-size: 13.5px;
  }
  .search button:hover { background: var(--accent-dark); }

  .links { margin-top: 40px; display: flex; gap: 22px; flex-wrap: wrap; justify-content: center; position: relative; z-index: 2; }
  .links a { color: #8b93a1; text-decoration: none; font-size: 14px; font-weight: 600; transition: color .2s; }
  .links a:hover { color: #fff; }

  .copy { margin-top: 34px; color: #6b7280; font-size: 13px; position: relative; z-index: 2; }

  @media (prefers-reduced-motion: reduce) {
    .deco, .illus { animation: none; }
  }
</style>
</head>
<body>

  <span class="deco d1" aria-hidden="true">?</span>
  <span class="deco d2" aria-hidden="true">?</span>
  <span class="deco d3" aria-hidden="true">?</span>

  <a href="{{ $prefix ?: '/' }}" class="logo">
    @if ($logo)
      <img src="{{ $logo }}" alt="">
    @else
      <span class="logo-mark">&lt;/&gt;</span>
    @endif
    <span>{{ $site }}</span>
  </a>

  <div class="code">404</div>

  <img class="illus" src="{{ asset('images/404-robot.png') }}" alt="A confused robot looking at signposts" onerror="this.style.display='none'" />

  <h1>Hmm… this page took a wrong turn.</h1>
  <p class="sub">The page you're looking for doesn't exist or may have moved. Even our robot isn't sure <b>which way to go</b>, but these links should help:</p>

  <div class="actions">
    <a href="{{ $prefix ?: '/' }}" class="btn btn-primary">← Back to homepage</a>
    <a href="{{ $prefix }}/posts" class="btn btn-ghost">Browse all posts →</a>
  </div>

  <form class="search" action="{{ $prefix }}/search" method="GET" role="search">
    <span class="s-icon">⌕</span>
    <input type="search" name="q" maxlength="80" placeholder="Search {{ $site }} instead…" aria-label="Search {{ $site }}" />
    <button type="submit">Search</button>
  </form>

  <nav class="links">
    <a href="{{ $prefix ?: '/' }}">Home</a>
    <a href="{{ $prefix }}/posts">All posts</a>
    <a href="{{ $prefix }}/categories">Categories</a>
    <a href="{{ $prefix }}/about">About</a>
    <a href="{{ $prefix }}/contact">Contact</a>
  </nav>

  <p class="copy">© {{ date('Y') }} {{ $site }}. {{ config('devnotes.site.footer') }}</p>

</body>
</html>