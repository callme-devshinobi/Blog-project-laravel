<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class CommentController extends Controller
{
    public function store(Request $request, Blog $blog, string $slug)
    {
        abort_if($blog->suspended_at, 404);

        $post = $blog->posts()->published()->where('slug', $slug)->firstOrFail();

        if (! config('devnotes.comments.enabled', true) || $blog->comments_mode === 'off') {
            return $this->backToComments()->withErrors(['body' => 'Comments are closed on this post.'], 'comment');
        }

        $waiting = 'Thanks! Your comment will appear once the blog owner has approved it.';

        // 1. bots fill in every field, including the hidden one. Pretend it worked.
        if ($request->filled('website')) {
            return $this->backToComments()->with('comment_ok', $waiting);
        }

        // 2. the form carries a signed time stamp: a form sent in under 3 seconds is a bot
        try {
            $started = (int) Crypt::decryptString((string) $request->input('started'));
        } catch (\Throwable $e) {
            $started = 0;
        }

        if ($started === 0 || $started > time() || time() - $started > 172800) {
            return $this->backToComments()->withInput()
                ->withErrors(['body' => 'This form has expired. Please try again.'], 'comment');
        }

        if (time() - $started < 3) {
            return $this->backToComments()->with('comment_ok', $waiting);
        }

        // 3. the form fields
        $user  = $request->user();   // empty for guests
        $rules = [
            'body'      => ['required', 'string', 'min:2', 'max:2000'],
            'parent_id' => ['nullable', 'integer'],
        ];

        if (! $user) {
            $rules['author_name']  = ['required', 'string', 'min:2', 'max:50'];
            $rules['author_email'] = ['nullable', 'email', 'max:120'];
        }

        $data = $request->validateWithBag('comment', $rules);

        // 4. a daily limit for each visitor (the address is kept only as a fingerprint)
        $ipHash = hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
        $limitKey = 'comments:' . $ipHash;

        if (RateLimiter::tooManyAttempts($limitKey, 20)) {
            return $this->backToComments()->withInput()
                ->withErrors(['body' => 'You\'ve posted a lot of comments today. Please come back tomorrow.'], 'comment');
        }

        // 5. tidy the text, and ignore the same comment sent twice
        $body = trim(preg_replace("/\r\n?/", "\n", $data['body']));
        $body = preg_replace("/\n{3,}/", "\n\n", $body);
        $bodyHash = sha1(Str::lower(preg_replace('/\s+/', ' ', $body)));

        $duplicate = Comment::where('post_id', $post->id)
            ->where('body_hash', $bodyHash)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if ($duplicate) {
            return $this->backToComments()->with('comment_ok', $waiting);
        }

        // 6. a reply goes under the top comment, and only to a comment that is visible
        $parentId = null;

        if (! empty($data['parent_id'])) {
            $parent = Comment::where('post_id', $post->id)->approved()->find($data['parent_id']);

            if ($parent) {
                $parentId = $parent->parent_id ?? $parent->id;
            }
        }

        // 7. decide whether it shows straight away
        $links = preg_match_all('~(?:https?://|www\.)~i', $body);

        if ($user && $user->id === $blog->user_id) {
            $status = 'approved';                                   // the blog owner
        } elseif ($links > 3) {
            $status = 'spam';                                       // stuffed with links
        } elseif ($links > 1) {
            $status = 'pending';                                    // links always need a look
        } else {
            $status = $blog->comments_mode === 'open' ? 'approved' : 'pending';
        }

        Comment::create([
            'post_id'      => $post->id,
            'blog_id'      => $blog->id,
            'parent_id'    => $parentId,
            'user_id'      => $user?->id,
            'author_name'  => $user ? $user->name : (string) Str::of(strip_tags($data['author_name']))->squish()->limit(50, ''),
            'author_email' => $user ? null : ($data['author_email'] ?? null),
            'body'         => $body,
            'status'       => $status,
            'ip_hash'      => $ipHash,
            'body_hash'    => $bodyHash,
            'approved_at'  => $status === 'approved' ? now() : null,
        ]);

        RateLimiter::hit($limitKey, 86400);

        return $this->backToComments()->with(
            'comment_ok',
            $status === 'approved' ? 'Thanks! Your comment is live.' : $waiting
        );
    }

    private function backToComments()
    {
        return back()->withFragment('comments');
    }
}