@props(['post', 'compact' => false])

@php
    $url   = $post->share_url;
    $title = $post->title;
    $enc   = fn ($v) => rawurlencode($v);

    // the icons are fixed drawings written here, never built from user text
    $fill   = fn (string $d) => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' . $d . '"/></svg>';
    $stroke = fn (string $inner) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';

    $networks = [
        'linkedin' => [
            'label' => 'LinkedIn',
            'href'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $enc($url),
            'icon'  => $fill('M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1s2.48 1.12 2.48 2.5zM.24 8.16h4.52V23H.24V8.16zM8.34 8.16h4.33v2.03h.06c.6-1.14 2.08-2.34 4.28-2.34 4.57 0 5.41 3.01 5.41 6.92V23h-4.51v-7.23c0-1.72-.03-3.94-2.4-3.94-2.4 0-2.77 1.87-2.77 3.81V23H8.34V8.16z'),
        ],
        'x' => [
            'label' => 'X',
            'href'  => 'https://x.com/intent/tweet?url=' . $enc($url) . '&text=' . $enc($title),
            'icon'  => $fill('M18.9 1.15h3.68l-8.04 9.19L24 22.85h-7.41l-5.8-7.58-6.64 7.58H.47l8.6-9.83L0 1.15h7.59l5.24 6.93 6.07-6.93zm-1.29 19.5h2.04L6.49 3.24H4.3l13.31 17.41z'),
        ],
        'facebook' => [
            'label' => 'Facebook',
            'href'  => 'https://www.facebook.com/sharer/sharer.php?u=' . $enc($url),
            'icon'  => $fill('M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z'),
        ],
        'whatsapp' => [
            'label' => 'WhatsApp',
            'href'  => 'https://wa.me/?text=' . $enc($title . ' ' . $url),
            'icon'  => $fill('M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z'),
        ],
        'telegram' => [
            'label' => 'Telegram',
            'href'  => 'https://t.me/share/url?url=' . $enc($url) . '&text=' . $enc($title),
            'icon'  => $fill('M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z'),
        ],
        'email' => [
            'label' => 'Email',
            'href'  => 'mailto:?subject=' . $enc($title) . '&body=' . $enc($url),
            'icon'  => $stroke('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>'),
        ],
    ];

    // the small version on the writer's list only needs the main ones
    if ($compact) {
        $networks = array_intersect_key($networks, array_flip(['linkedin', 'x', 'whatsapp']));
    }

    $copyIcon  = $stroke('<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>');
    $doneIcon  = $stroke('<polyline points="20 6 9 17 4 12"/>');
    $shareIcon = $stroke('<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>');
@endphp

@if ($compact)
  <details class="share-menu" data-share data-url="{{ $url }}" data-title="{{ $title }}">
    <summary class="share-icon" title="Share" aria-label="Share this post">{!! $shareIcon !!}</summary>
    <div class="share-pop">
      @foreach ($networks as $key => $n)
        <a href="{{ $n['href'] }}" class="share-icon share-{{ $key }}" target="_blank" rel="noopener noreferrer"
           title="Share on {{ $n['label'] }}" aria-label="Share on {{ $n['label'] }}">{!! $n['icon'] !!}</a>
      @endforeach
      <button type="button" class="share-icon" data-copy title="Copy link" aria-label="Copy link">
        <span class="ic-copy">{!! $copyIcon !!}</span><span class="ic-done">{!! $doneIcon !!}</span>
      </button>
    </div>
  </details>
@else
  <div class="share" data-share data-url="{{ $url }}" data-title="{{ $title }}">
    <span class="share-label">Share</span>

    @foreach ($networks as $key => $n)
      <a href="{{ $n['href'] }}" class="share-icon share-{{ $key }}"
         @if ($key !== 'email') target="_blank" rel="noopener noreferrer" @endif
         title="{{ $key === 'email' ? 'Share by email' : 'Share on ' . $n['label'] }}"
         aria-label="{{ $key === 'email' ? 'Share by email' : 'Share on ' . $n['label'] }}">{!! $n['icon'] !!}</a>
    @endforeach

    <button type="button" class="share-icon" data-copy title="Copy link" aria-label="Copy link">
      <span class="ic-copy">{!! $copyIcon !!}</span><span class="ic-done">{!! $doneIcon !!}</span>
    </button>

    <button type="button" class="share-icon" data-native hidden title="More ways to share" aria-label="More ways to share">{!! $shareIcon !!}</button>
  </div>
@endif

@once
  <script>
    document.addEventListener('click', function (e) {
      var copy = e.target.closest('[data-copy]');
      var nat  = e.target.closest('[data-native]');

      if (copy) {
        var wrap = copy.closest('[data-share]');
        var url  = wrap.dataset.url;

        var done = function () {
          copy.classList.add('is-copied');
          copy.setAttribute('aria-label', 'Link copied');
          setTimeout(function () {
            copy.classList.remove('is-copied');
            copy.setAttribute('aria-label', 'Copy link');
          }, 1800);
        };

        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(url).then(done);
        } else {
          window.prompt('Copy this link', url);
        }
      }

      if (nat) {
        var w = nat.closest('[data-share]');
        navigator.share({ title: w.dataset.title, url: w.dataset.url }).catch(function () {});
      }
    });

    // the phone's own share sheet, only where the browser has one
    if (navigator.share) {
      document.querySelectorAll('[data-native]').forEach(function (b) { b.hidden = false; });
    }
  </script>
@endonce