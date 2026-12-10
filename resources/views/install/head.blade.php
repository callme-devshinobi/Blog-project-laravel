<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Install {{ config('app.name', 'DevNotes') }}</title>
  <style>
    :root{--bg:#f6f7fb;--card:#fff;--text:#191a2e;--muted:#63667a;--border:#e1e3ee;--accent:#6c63ff;--accent-d:#5a52e0;--ok:#16a34a;--bad:#dc2626;--warn:#d97706}
    @media (prefers-color-scheme:dark){:root{--bg:#0c0c16;--card:#151526;--text:#ecedf7;--muted:#a1a4bb;--border:#2a2b44}}
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;background:var(--bg);color:var(--text);line-height:1.55;padding:32px 16px}
    .wrap{max-width:720px;margin:0 auto}
    .brand{font-weight:800;font-size:1.3rem;margin-bottom:6px}
    .sub{color:var(--muted);margin-bottom:22px}
    .steps{display:flex;gap:8px;margin-bottom:22px;flex-wrap:wrap}
    .steps span{font-size:.78rem;font-weight:700;padding:5px 12px;border-radius:999px;border:1px solid var(--border);color:var(--muted)}
    .steps span.on{background:var(--accent);border-color:var(--accent);color:#fff}
    .steps span.done{border-color:var(--ok);color:var(--ok)}
    .card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:26px;margin-bottom:20px}
    h1{font-size:1.35rem;margin-bottom:6px} h2{font-size:1.02rem;margin:0 0 12px}
    .muted{color:var(--muted);font-size:.9rem}
    .check{display:flex;gap:10px;padding:9px 0;border-bottom:1px solid var(--border);font-size:.92rem}
    .check:last-child{border-bottom:0}
    .ic{font-weight:800;width:18px;flex:none}.ok{color:var(--ok)}.bad{color:var(--bad)}.warn{color:var(--warn)}
    .hint{display:block;color:var(--muted);font-size:.82rem;margin-top:2px}
    label{display:block;font-weight:600;font-size:.88rem;margin:14px 0 5px}
    input,select{width:100%;padding:11px 13px;border:1px solid var(--border);border-radius:9px;background:var(--bg);color:var(--text);font:inherit;font-size:.93rem}
    input:focus,select:focus{outline:2px solid var(--accent);border-color:var(--accent)}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:14px}
    @media (max-width:560px){.row{grid-template-columns:1fr}}
    .btn{display:inline-block;background:var(--accent);color:#fff;border:0;padding:12px 26px;border-radius:10px;font-weight:700;font-size:.95rem;cursor:pointer;text-decoration:none}
    .btn:hover{background:var(--accent-d)} .btn[disabled]{opacity:.5;cursor:not-allowed}
    .btn.ghost{background:transparent;color:var(--text);border:1px solid var(--border)}
    .alert{padding:12px 15px;border-radius:10px;margin-bottom:18px;font-size:.9rem;background:rgba(220,38,38,.1);color:var(--bad);border:1px solid rgba(220,38,38,.3)}
    .note{padding:12px 15px;border-radius:10px;margin-top:16px;font-size:.88rem;background:rgba(217,119,6,.1);color:var(--text);border:1px solid rgba(217,119,6,.35)}
    .err{color:var(--bad);font-size:.8rem;margin-top:4px}
    details summary{cursor:pointer;font-weight:700;font-size:.95rem}
    code{background:var(--bg);border:1px solid var(--border);padding:1px 6px;border-radius:5px;font-size:.85em}
    .actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:22px}
  </style>
</head>
<body>
<div class="wrap">
  <div class="brand">{{ config('app.name', 'DevNotes') }} installer</div>
  <p class="sub">A few details and your site is ready. This takes about two minutes.</p>
  <div class="steps">
    <span class="{{ $step > 1 ? 'done' : ($step === 1 ? 'on' : '') }}">1 · Requirements</span>
    <span class="{{ $step > 2 ? 'done' : ($step === 2 ? 'on' : '') }}">2 · Site &amp; database</span>
    <span class="{{ $step === 3 ? 'on' : '' }}">3 · Done</span>
  </div>
