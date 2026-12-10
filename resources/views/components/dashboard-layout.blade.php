@props(['title' => 'Dashboard'])

<x-layout>
    <div class="dashboard-page">
      <div class="db-shell">

        {{-- Sidebar --}}
        <aside class="db-side" id="dbSide">
          <button type="button" class="db-close" id="dbClose" aria-label="Close menu">✕</button>
          <nav class="db-nav">
            <a href="{{ route('dashboard') }}" class="db-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><span class="db-link-icon">🏠</span> Dashboard</a>
            <a href="{{ route('profile') }}" class="db-link {{ request()->routeIs('profile') ? 'active' : '' }}"><span class="db-link-icon">👤</span> Profile</a>
            <a href="{{ route('posts.published') }}" class="db-link {{ request()->routeIs('posts.published') ? 'active' : '' }}"><span class="db-link-icon">📄</span> My Posts</a>
            <a href="{{ route('posts.drafts') }}" class="db-link {{ request()->routeIs('posts.drafts') ? 'active' : '' }}"><span class="db-link-icon">📝</span> Drafts</a>
            <a href="{{ route('posts.create') }}" class="db-link {{ request()->routeIs('posts.create') ? 'active' : '' }}"><span class="db-link-icon">✏️</span> New Post</a>
            <a href="{{ route('settings') }}" class="db-link {{ request()->routeIs('settings') ? 'active' : '' }}"><span class="db-link-icon">⚙️</span> Settings</a>
            @php $pendingComments = auth()->user()->blog ? \App\Models\Comment::where('blog_id', auth()->user()->blog->id)->where('status', 'pending')->count() : 0; @endphp
            <a href="{{ route('comments') }}" class="db-link {{ request()->routeIs('comments*') ? 'active' : '' }}">
              <span class="db-link-icon">💬</span> Comments
              @if ($pendingComments)<span class="adm-badge adm-badge-susp" style="margin:0 0 0 auto;">{{ $pendingComments }}</span>@endif
            </a>
            <a href="{{ route('appearance.index') }}" class="db-link {{ request()->routeIs('appearance.*') ? 'active' : '' }}"><span class="db-link-icon">🎨</span> Themes</a>
            @if (auth()->user()->blog)
  <a href="{{ route('blog.show', auth()->user()->blog) }}" class="db-link" target="_blank">
    <span class="db-link-icon">🌐</span> My Blog
  </a>
@endif
          </nav>

          <div class="db-promo">
            <span class="db-laptop">💻</span>
            <p>Keep writing,<br>keep sharing!</p>
          </div>
        </aside>
        <div class="db-backdrop" id="dbBackdrop"></div>

        {{-- Main --}}
        <main class="db-main">

          <div class="db-topbar">
            <div class="db-topbar-left">
              <button type="button" class="db-burger" id="dbBurger" aria-label="Open menu" aria-expanded="false" aria-controls="dbSide">☰</button>
              <h1>{{ $title }}</h1>
            </div>
            <div class="db-user">
              <span class="db-avatar" @if (auth()->user()->avatar_url) style="background:center/cover no-repeat url('{{ auth()->user()->avatar_url }}')" @endif>{{ auth()->user()->avatar_url ? '' : auth()->user()->initials }}</span>
              <b>{{ auth()->user()->name }}</b>
            </div>
          </div>
          @if (auth()->user()->blog?->suspended_at)
            <div class="adm-banner" role="alert">
              <b>Your blog is suspended.</b>
              Your blog and its posts are hidden from readers and you can't publish new posts.
              @if (auth()->user()->blog->suspended_reason)
                Reason: {{ auth()->user()->blog->suspended_reason }}.
              @endif
              If you think this is a mistake, please contact support.
            </div>
          @endif
          {{ $slot }}

        </main>
      </div>

      <script>
        const dbSide     = document.getElementById('dbSide');
        const dbBackdrop = document.getElementById('dbBackdrop');
        const dbBurger   = document.getElementById('dbBurger');

        function setMenu(open) {
          dbSide.classList.toggle('open', open);
          dbBackdrop.classList.toggle('open', open);
          dbBurger.setAttribute('aria-expanded', open);
          document.body.style.overflow = open ? 'hidden' : '';
        }

        dbBurger.addEventListener('click', () => setMenu(true));
        document.getElementById('dbClose').addEventListener('click', () => setMenu(false));
        dbBackdrop.addEventListener('click', () => setMenu(false));
        document.addEventListener('keydown', e => { if (e.key === 'Escape') setMenu(false); });
        dbSide.querySelectorAll('a').forEach(a => a.addEventListener('click', () => setMenu(false)));
        window.addEventListener('resize', () => { if (window.innerWidth > 860) setMenu(false); });
      </script>
    </div>
</x-layout>