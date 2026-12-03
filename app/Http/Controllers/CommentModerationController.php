<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CommentModerationController extends Controller
{
    public function index(Request $request)
    {
        $blog = $request->user()->blog;
        abort_if(! $blog, 403);

        $status = $request->query('status', 'pending');

        $comments = Comment::with(['post', 'blog', 'parent'])
            ->where('blog_id', $blog->id)
            ->when(in_array($status, ['pending', 'approved', 'spam'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = Comment::where('blog_id', $blog->id)
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('comments.index', compact('blog', 'comments', 'status', 'counts'));
    }

    public function settings(Request $request)
    {
        $blog = $request->user()->blog;
        abort_if(! $blog, 403);

        $data = $request->validate([
            'comments_mode' => ['required', Rule::in(['open', 'moderated', 'off'])],
        ]);

        $blog->forceFill(['comments_mode' => $data['comments_mode']])->save();

        return back()->with('success', 'Comment settings saved.');
    }

    public function approve(Request $request, Comment $comment)
    {
        $this->mine($request, $comment)->forceFill(['status' => 'approved', 'approved_at' => now()])->save();

        return back()->with('success', 'Comment approved.');
    }

    public function spam(Request $request, Comment $comment)
    {
        $this->mine($request, $comment)->forceFill(['status' => 'spam', 'approved_at' => null])->save();

        return back()->with('success', 'Marked as spam. It is hidden from readers.');
    }

    public function destroy(Request $request, Comment $comment)
    {
        $this->mine($request, $comment)->delete();

        return back()->with('success', 'Comment deleted.');
    }

    /** The blog owner answers a comment; it goes live straight away. */
    public function reply(Request $request, Comment $comment)
    {
        $this->mine($request, $comment);

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ]);

        $body = trim($data['body']);

        Comment::create([
            'post_id'     => $comment->post_id,
            'blog_id'     => $comment->blog_id,
            'parent_id'   => $comment->parent_id ?? $comment->id,
            'user_id'     => $request->user()->id,
            'author_name' => $request->user()->name,
            'body'        => $body,
            'status'      => 'approved',
            'body_hash'   => sha1($body),
            'approved_at' => now(),
        ]);

        // answering a comment makes it visible, so the reply has something to sit under
        if ($comment->status !== 'approved') {
            $comment->forceFill(['status' => 'approved', 'approved_at' => now()])->save();
        }

        return back()->with('success', 'Reply posted.');
    }

    private function mine(Request $request, Comment $comment): Comment
    {
        $blog = $request->user()->blog;

        abort_unless($blog && $comment->blog_id === $blog->id, 404);

        return $comment;
    }
}