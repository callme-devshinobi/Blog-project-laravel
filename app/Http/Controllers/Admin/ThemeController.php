<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Theme;
use App\Support\ThemeException;
use App\Support\ThemeInstaller;
use Illuminate\Http\Request;

class ThemeController extends Controller
{
    public function index()
    {
        $themes = Theme::orderByDesc('is_default')->orderBy('name')->get();
        $usage = Blog::selectRaw('theme_id, count(*) as c')
            ->whereNotNull('theme_id')->where('theme_id', '>', 0)
            ->groupBy('theme_id')->pluck('c', 'theme_id');

        return view('admin.themes.index', compact('themes', 'usage'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'package' => ['required', 'file', 'mimes:zip', 'max:10240'],
        ], [
            'package.max' => 'The theme zip must be 10 MB or smaller.',
        ]);

        try {
            $theme = ThemeInstaller::install($request->file('package')->getRealPath());
        } catch (ThemeException $e) {
            return back()->withErrors(['package' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['package' => 'Something went wrong while installing the theme. Check storage/logs/laravel.log.']);
        }

        return back()->with('success', "Theme “{$theme->name}” (v{$theme->version}) installed.");
    }

    public function update(Request $request, Theme $theme)
    {
        $action = $request->validate([
            'action' => ['required', 'in:toggle_enabled,toggle_pro,make_default,clear_default'],
        ])['action'];

        switch ($action) {
            case 'toggle_enabled':
                $theme->is_enabled = ! $theme->is_enabled;
                if (! $theme->is_enabled) {
                    $theme->is_default = false;
                }
                break;
            case 'toggle_pro':
                $theme->is_pro = ! $theme->is_pro;
                break;
            case 'make_default':
                Theme::where('id', '!=', $theme->id)->update(['is_default' => false]);
                $theme->is_default = true;
                $theme->is_enabled = true;
                break;
            case 'clear_default':
                $theme->is_default = false;
                break;
        }

        $theme->save();

        return back()->with('success', 'Theme updated.');
    }

    public function destroy(Theme $theme)
    {
        Blog::where('theme_id', $theme->id)->update(['theme_id' => null]);
        ThemeInstaller::delete($theme);
        $theme->delete();

        return back()->with('success', 'Theme deleted. Blogs that used it now follow the site default.');
    }
}
