<?php

namespace App\Support;

use App\Mail\ContactMessageMail;
use App\Models\Blog;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Decides who receives a contact-form message and sends it.
 *   - form on a user's blog   -> that blogger's public contact email, or their account email if none is set
 *   - form on the main site   -> the "Contact form recipient" set in Admin -> Email,
 *                                or the first admin's email if that is empty
 */
class ContactNotifier
{
    public static function recipient(?Blog $blog): ?string
    {
        if ($blog) {
            return $blog->contact_email ?: $blog->user?->email;
        }

        return MailSettings::get('contact_recipient')
            ?: User::where('is_admin', true)->orderBy('id')->value('email');
    }

    /** Returns true if the email was handed to the mail server. */
    public static function send(?Blog $blog, string $name, string $email, string $message, ?string $subject = null): bool
    {
        $to = self::recipient($blog);

        if (! $to) {
            logger()->warning('Contact form: no recipient found', ['blog' => $blog?->id]);

            return false;
        }

        try {
            Mail::to($to)->send(new ContactMessageMail($name, $email, $message, $subject, $blog?->title));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
