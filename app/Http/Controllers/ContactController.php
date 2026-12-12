<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Support\ContactNotifier;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    /** Subject choices shown in the form (key => label sent in the email). */
    public const SUBJECTS = [
        'general' => 'General enquiry',
        'topic' => 'Suggest a topic',
        'collab' => 'Collaboration / sponsorship',
        'feedback' => 'Feedback on an article',
        'bug' => 'Report a code issue',
    ];

    /** Contact form on the main site -> goes to the site admin. */
    public function site(Request $request)
    {
        return $this->handle($request, null);
    }

    /** Contact form on a blogger's blog -> goes to that blogger. */
    public function blog(Request $request, Blog $blog)
    {
        return $this->handle($request, $blog);
    }

    private function handle(Request $request, ?Blog $blog)
    {
        // Hidden "website" field: real visitors leave it empty, bots fill it in.
        // Pretend it worked so the bot learns nothing.
        if (filled($request->input('website'))) {
            return back()->with('contact_sent', 'Thanks! Your message has been sent.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['nullable', 'in:'.implode(',', array_keys(self::SUBJECTS))],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $sent = ContactNotifier::send(
            $blog,
            $data['name'],
            $data['email'],
            $data['message'],
            self::SUBJECTS[$data['subject'] ?? 'general'],
        );

        if (! $sent) {
            return back()->withInput()->with('contact_error',
                'Sorry, your message could not be sent right now. Please try again later.');
        }

        return back()->with('contact_sent', 'Thanks! Your message has been sent.');
    }
}
