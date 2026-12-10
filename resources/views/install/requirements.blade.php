@php $step = 1; @endphp
@include('install.head')

<div class="card">
  <h1>Server requirements</h1>
  <p class="muted" style="margin-bottom:12px">We check that your hosting can run the app.</p>

  @foreach ($checks as $c)
    <div class="check">
      <span class="ic {{ $c['ok'] ? 'ok' : ($c['required'] ? 'bad' : 'warn') }}">{{ $c['ok'] ? '✓' : ($c['required'] ? '✗' : '!') }}</span>
      <span>
        {{ $c['label'] }}
        @if (! $c['ok'] && $c['hint'])<span class="hint">{{ $c['hint'] }}</span>@endif
      </span>
    </div>
  @endforeach

  <div class="actions">
    @if ($passed)
      <a class="btn" href="/install/setup">Continue →</a>
    @else
      <a class="btn ghost" href="/install">Check again</a>
      <span class="muted" style="align-self:center">Fix the items marked ✗, then check again.</span>
    @endif
  </div>
</div>

@include('install.foot')
