<!doctype html>
<html><body style="margin:0;background:#f4f5fa;font-family:Arial,Helvetica,sans-serif;color:#1c1e2b">
<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:32px 16px">
<table width="100%" style="max-width:520px;background:#fff;border-radius:12px;padding:32px" cellpadding="0" cellspacing="0"><tr><td>
    <h2 style="margin:0 0 16px;font-size:20px">Hi {{ $user->name }},</h2>
    <p style="line-height:1.6;margin:0 0 16px">
        Your <b>{{ config('app.name') }} Pro</b> plan ends on <b>{{ $endsAt->format('l, j F Y') }}</b>.
        After that your blog goes back to the free plan, and Pro features such as custom domains and themes stop working.
    </p>
    <p style="line-height:1.6;margin:0 0 24px">Renew now and the extra time is added to what you have left, so nothing is lost.</p>
    <p style="margin:0 0 24px"><a href="{{ $renewUrl }}" style="background:#6c63ff;color:#fff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold;display:inline-block">Renew Pro</a></p>
    <p style="font-size:12px;color:#777;margin:0">You are receiving this because you have a Pro plan on {{ config('app.name') }}.</p>
</td></tr></table>
</td></tr></table>
</body></html>
