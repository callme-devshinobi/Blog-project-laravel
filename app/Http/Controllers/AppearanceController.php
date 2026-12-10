<?php

namespace App\Http\Controllers;

use App\Models\Theme;
use Illuminate\Http\Request;

/** A blogger chooses the theme for their own blog. */
class AppearanceController extends Controller
{
    public function index(Request $request)
    {
        $blog = $request->user()->blog;
        abort_unless($blog, 404);

        $themes = Theme::enabled()->orderBy('name')->get();
        $default = Theme::enabled()->where('is_default', true)->first();

        // 'default' | 'none' | theme id
        $current = $blog->theme_id === null ? 'default' : ((int) $blog->theme_id === 0 ? 'none' : (int) $blog->theme_id);

        return view('dashboard.appearance', [
            'blog'     => $blog,
            'themes'   => $themes,
            'default'  => $default,
            'current'  => $current,
            'isPro'    => $request->user()->hasPro(),
        ]);
    }

    public function update(Request $request)
    {
        $blog = $request->user()->blog;
        abort_unless($blog, 404);

        $choice = $request->validate(['theme' => ['required', 'string', 'max:20']])['theme'];

        if ($choice === 'default') {
            $blog->theme_id = null;
        } elseif ($choice === 'none') {
            $blog->theme_id = 0;
        } else {
            $theme = Theme::enabled()->find((int) $choice);
            if (! $theme || ! ctype_digit($choice)) {
                return back()->withErrors(['theme' => 'That theme is not available.']);
            }
            if ($theme->is_pro && ! $request->user()->hasPro()) {
                return back()->withErrors(['theme' => 'This theme is part of the Pro plan.']);
            }
            $blog->theme_id = $theme->id;
        }

        $blog->save();

        return back()->with('success', 'Your blog theme has been updated.');
    }
}
