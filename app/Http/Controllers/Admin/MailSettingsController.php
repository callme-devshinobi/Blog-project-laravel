<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\MailSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MailSettingsController extends Controller
{
    public function edit()
    {
        $saved = MailSettings::all();

        return view('admin.email', [
            'v' => [
                'host' => $saved['host'] ?? config('mail.mailers.smtp.host'),
                'port' => $saved['port'] ?? config('mail.mailers.smtp.port', 587),
                'encryption' => $saved['encryption'] ?? 'tls',
                'username' => $saved['username'] ?? config('mail.mailers.smtp.username'),
                'from_address' => $saved['from_address'] ?? config('mail.from.address'),
                'from_name' => $saved['from_name'] ?? config('mail.from.name'),
                'contact_recipient' => $saved['contact_recipient'] ?? '',
            ],
            'hasPassword' => MailSettings::hasPassword(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'host' => ['required', 'regex:/^[A-Za-z0-9.\-]+$/', 'max:255'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['required', 'in:tls,ssl'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:100'],
            'contact_recipient' => ['nullable', 'email', 'max:255'],
        ]);

        MailSettings::save($data);

        return back()->with('success', 'Email settings saved. Send a test email to check them.');
    }

    public function test(Request $request)
    {
        MailSettings::apply();
        Mail::purge();   // drop any mailer built with the old settings

        $to = $request->user()->email;

        try {
            Mail::raw('This is a test email from '.config('app.name').'. If you can read this, your SMTP settings work.', function ($m) use ($to) {
                $m->to($to)->subject('Test email from '.config('app.name'));
            });
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The test email failed: '.mb_substr($e->getMessage(), 0, 300));
        }

        return back()->with('success', "Test email sent to {$to}. Check your inbox (and spam folder).");
    }
}
