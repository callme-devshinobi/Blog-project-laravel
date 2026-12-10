<x-dashboard-layout>
    <style>
        .ap-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px;margin-top:20px}
        .ap-card{display:block;border:2px solid var(--border,#e8e9f2);border-radius:12px;overflow:hidden;background:var(--card,#fff);cursor:pointer;position:relative}
        .ap-card input{position:absolute;opacity:0;pointer-events:none}
        .ap-card:has(input:checked){border-color:#6c63ff;box-shadow:0 0 0 3px rgba(108,99,255,.2)}
        .ap-card:has(input:disabled){opacity:.6;cursor:not-allowed}
        .ap-card img,.ap-ph{width:100%;aspect-ratio:16/10;object-fit:cover;display:flex;align-items:center;justify-content:center;background:#e9e9f3;color:#666;font-size:.85rem}
        .ap-body{padding:14px}.ap-body b{display:block;font-size:1rem}
        .ap-body span{color:var(--text-muted,#63667a);font-size:.82rem}
        .ap-pro{display:inline-block;margin-left:6px;font-size:.68rem;font-weight:700;padding:2px 8px;border-radius:999px;background:#fff3cd;color:#8a6d00}
        .ap-btn{margin-top:22px;background:#6c63ff;color:#fff;border:0;padding:11px 24px;border-radius:10px;font-weight:700;cursor:pointer}
        .ap-alert{padding:12px 16px;border-radius:10px;margin:14px 0;font-size:.9rem}
        .ap-ok{background:#d1f5df;color:#146c2e}.ap-err{background:#fde2e2;color:#9b1c1c}
    </style>

    <div style="max-width:960px">
        <h1 style="font-size:1.5rem;font-weight:800">Appearance</h1>
        <p style="color:var(--text-muted,#63667a);margin-top:6px">
            Choose how your blog looks to readers. This only changes the design — your posts and settings stay the same.
        </p>

        @if (session('success'))<div class="ap-alert ap-ok">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="ap-alert ap-err">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('appearance.update') }}">
            @csrf
            <div class="ap-grid">
                <label class="ap-card">
                    <input type="radio" name="theme" value="default" @checked($current === 'default')>
                    <div class="ap-ph">Site default{{ $default ? ': ' . $default->name : '' }}</div>
                    <div class="ap-body"><b>Follow the site default</b><span>Updates automatically if the site design changes.</span></div>
                </label>

                <label class="ap-card">
                    <input type="radio" name="theme" value="none" @checked($current === 'none')>
                    <div class="ap-ph">Classic</div>
                    <div class="ap-body"><b>Classic</b><span>The original DevNotes look.</span></div>
                </label>

                @foreach ($themes as $t)
                    @php $locked = $t->is_pro && ! $isPro; @endphp
                    <label class="ap-card">
                        <input type="radio" name="theme" value="{{ $t->id }}" @checked($current === $t->id) @disabled($locked)>
                        @if ($t->previewUrl())
                            <img src="{{ $t->previewUrl() }}" alt="{{ $t->name }}" loading="lazy">
                        @else
                            <div class="ap-ph">No preview</div>
                        @endif
                        <div class="ap-body">
                            <b>{{ $t->name }} @if ($t->is_pro)<span class="ap-pro">PRO</span>@endif</b>
                            <span>{{ $t->description ?: ($t->author ? 'by ' . $t->author : '') }}</span>
                            @if ($locked)<span style="display:block;margin-top:4px">Upgrade to Pro to use this theme.</span>@endif
                        </div>
                    </label>
                @endforeach
            </div>

            <button class="ap-btn" type="submit">Save theme</button>
            <a href="{{ '/@' . $blog->subdomain }}" target="_blank" rel="noopener" style="margin-left:14px;font-weight:600;color:#6c63ff">View my blog ↗</a>
        </form>
    </div>
</x-dashboard-layout>
