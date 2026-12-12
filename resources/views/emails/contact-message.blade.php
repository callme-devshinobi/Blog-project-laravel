<!doctype html>
<html><body style="margin:0;background:#f4f5fa;font-family:Arial,Helvetica,sans-serif;color:#1c1e2b">
<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">
<table width="100%" style="max-width:560px;background:#fff;border-radius:12px;padding:32px" cellpadding="0" cellspacing="0"><tr><td>
    <h2 style="margin:0 0 6px;font-size:18px">New contact message</h2>
    <p style="margin:0 0 20px;color:#777;font-size:13px">via {{ $blogTitle ?: config('app.name') }}</p>
    <p style="margin:0 0 4px"><b>From:</b> {{ $senderName }} &lt;{{ $senderEmail }}&gt;</p>
    @if($subjectLine)<p style="margin:0 0 16px"><b>Subject:</b> {{ $subjectLine }}</p>@endif
    <div style="border-top:1px solid #eee;padding-top:16px;line-height:1.6">{!! nl2br(e($body)) !!}</div>
    <p style="font-size:12px;color:#777;margin:24px 0 0">Press Reply to answer {{ $senderName }} directly.</p>
</td></tr></table>
</td></tr></table>
</body></html>
