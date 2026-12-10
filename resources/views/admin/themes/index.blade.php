<x-admin-layout>
    <style>
        .th-wrap{max-width:1000px}
        .th-box{background:var(--card,#fff);border:1px solid var(--border,#e8e9f2);border-radius:12px;padding:22px;margin-bottom:24px}
        .th-box h2{font-size:1.1rem;font-weight:800;margin-bottom:6px}
        .th-muted{color:var(--text-muted,#63667a);font-size:.88rem}
        .th-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px}
        .th-card{border:1px solid var(--border,#e8e9f2);border-radius:12px;overflow:hidden;background:var(--card,#fff);display:flex;flex-direction:column}
        .th-card img,.th-noimg{width:100%;aspect-ratio:16/10;object-fit:cover;background:#ddd;display:flex;align-items:center;justify-content:center;color:#777;font-size:.85rem}
        .th-body{padding:16px;display:flex;flex-direction:column;gap:8px;flex:1}
        .th-body h3{font-size:1rem;font-weight:800}
        .th-tags{display:flex;gap:6px;flex-wrap:wrap}
        .th-tag{font-size:.7rem;font-weight:700;padding:2px 8px;border-radius:999px;background:rgba(108,99,255,.12);color:#5a52e0}
        .th-tag.off{background:#eee;color:#666}.th-tag.pro{background:#fff3cd;color:#8a6d00}.th-tag.def{background:#d1f5df;color:#146c2e}
        .th-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:auto;padding-top:8px}
        .th-btn{border:1px solid var(--border,#d6d8e6);background:transparent;color:inherit;font:inherit;font-size:.8rem;font-weight:600;padding:6px 12px;border-radius:8px;cursor:pointer}
        .th-btn:hover{border-color:#6c63ff;color:#6c63ff}.th-btn.danger:hover{border-color:#e5484d;color:#e5484d}
        .th-primary{background:#6c63ff;color:#fff;border:0;padding:10px 20px;border-radius:10px;font-weight:700;cursor:pointer}
        .th-alert{padding:12px 16px;border-radius:10px;margin-bottom:18px;font-size:.9rem}
        .th-ok{background:#d1f5df;color:#146c2e}.th-err{background:#fde2e2;color:#9b1c1c}
    </style>

    <div class="th-wrap">
        <h1 style="font-size:1.5rem;font-weight:800;margin-bottom:18px">Themes</h1>

        @if (session('success'))<div class="th-alert th-ok">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="th-alert th-err">{{ $errors->first() }}</div>@endif

        <div class="th-box">
            <h2>Upload a theme</h2>
            <p class="th-muted" style="margin-bottom:14px">
                A theme is a <b>.zip</b> containing <code>theme.json</code> and <code>theme.css</code> (plus optional
                images / fonts and a <code>preview.png</code>). Uploading a zip with the same <code>slug</code> updates that theme.
                Themes are CSS only: no JavaScript, HTML or PHP is accepted, and external links are blocked.
            </p>
            <form method="POST" action="{{ route('admin.themes.store') }}" enctype="multipart/form-data" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
                @csrf
                <input type="file" name="package" accept=".zip,application/zip" required>
                <button class="th-primary" type="submit">Upload &amp; install</button>
            </form>
        </div>

        <div class="th-box">
            <h2>Installed themes</h2>
            <p class="th-muted" style="margin-bottom:16px">
                <b>Site default</b> styles the main site and every blog that hasn’t picked a theme.
                <b>Pro only</b> themes can only be selected by Pro bloggers.
            </p>

            @if ($themes->isEmpty())
                <p class="th-muted">No themes installed yet. Upload one above.</p>
            @else
                <div class="th-grid">
                    @foreach ($themes as $t)
                        <div class="th-card">
                            @if ($t->previewUrl())
                                <img src="{{ $t->previewUrl() }}" alt="{{ $t->name }} preview" loading="lazy">
                            @else
                                <div class="th-noimg">No preview</div>
                            @endif
                            <div class="th-body">
                                <h3>{{ $t->name }} <span class="th-muted" style="font-weight:500">v{{ $t->version }}</span></h3>
                                @if ($t->author)<div class="th-muted">by {{ $t->author }}</div>@endif
                                @if ($t->description)<div class="th-muted">{{ $t->description }}</div>@endif
                                <div class="th-tags">
                                    @if ($t->is_default)<span class="th-tag def">Site default</span>@endif
                                    @if ($t->is_pro)<span class="th-tag pro">Pro only</span>@endif
                                    <span class="th-tag {{ $t->is_enabled ? '' : 'off' }}">{{ $t->is_enabled ? 'Enabled' : 'Disabled' }}</span>
                                    <span class="th-tag off">{{ $usage[$t->id] ?? 0 }} blog(s)</span>
                                </div>
                                <div class="th-actions">
                                    @foreach ([
                                        ['toggle_enabled', $t->is_enabled ? 'Disable' : 'Enable'],
                                        ['toggle_pro', $t->is_pro ? 'Make free' : 'Make Pro only'],
                                        [$t->is_default ? 'clear_default' : 'make_default', $t->is_default ? 'Unset default' : 'Set as site default'],
                                    ] as [$action, $label])
                                        <form method="POST" action="{{ route('admin.themes.update', $t) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="action" value="{{ $action }}">
                                            <button class="th-btn" type="submit">{{ $label }}</button>
                                        </form>
                                    @endforeach
                                    <form method="POST" action="{{ route('admin.themes.destroy', $t) }}" onsubmit="return confirm('Delete this theme? Blogs using it will fall back to the site default.')">
                                        @csrf @method('DELETE')
                                        <button class="th-btn danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>
