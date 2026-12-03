<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Comment;
use App\Support\PlanSettings;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function index(Request $request)
    {
        $q      = trim(str_replace(['%', '_'], '', (string) $request->query('q', '')));
        $status = $request->query('status');

        $comments = Comment::with(['post', 'blog', 'parent'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('author_name', 'like', "%{$q}%")
                ->orWhere('author_email', 'like', "%{$q}%")
                ->orWhere('body', 'like', "%{$q}%")))
            ->when(in_array($status, ['pending', 'approved', 'spam'], true), fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $counts = Comment::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.comments.index', compact('comments', 'counts', 'q', 'status'));
    }

    public function approve(Comment $comment)
    {
        $comment->forceFill(['status' => 'approved', 'approved_at' => now()])->save();

        ActivityLog::record('comment.approved', 'An admin approved a comment by ' . $comment->author_name, $comment);

        return back()->with('success', 'Comment approved.');
    }

    public function spam(Comment $comment)
    {
        $comment->forceFill(['status' => 'spam', 'approved_at' => null])->save();

        ActivityLog::record('comment.spam', 'An admin marked a comment by ' . $comment->author_name . ' as spam', $comment);

        return back()->with('success', 'Marked as spam.');
    }

    public function destroy(Comment $comment)
    {
        $name = $comment->author_name;
        $comment->delete();

        ActivityLog::record('comment.deleted', 'An admin deleted a comment by ' . $name);

        return back()->with('success', 'Comment deleted.');
    }

    public function clearSpam()
    {
        $count = Comment::where('status', 'spam')->count();
        Comment::where('status', 'spam')->delete();

        ActivityLog::record('comment.deleted', 'An admin deleted ' . $count . ' spam comments');

        return back()->with('success', $count . ' spam comments deleted.');
    }

    public function toggle(Request $request)
    {
        $data = $request->validate(['comments_enabled' => ['required', 'in:0,1']]);

        PlanSettings::set(['comments_enabled' => $data['comments_enabled']]);

        ActivityLog::record('comment.settings', 'An admin turned comments ' . ($data['comments_enabled'] === '1' ? 'on' : 'off') . ' for the whole site');

        return back()->with('success', 'Saved.');
    }
}