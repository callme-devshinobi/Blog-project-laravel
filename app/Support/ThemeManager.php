<?php

namespace App\Support;

use App\Models\Blog;
use App\Models\Theme;

class ThemeManager
{
    /** Which theme (if any) should style this request? */
    public static function forBlog(?Blog $blog): ?Theme
    {
        if ($blog && $blog->theme_id !== null) {
            if ((int) $blog->theme_id === 0) {
                return null; // blogger explicitly chose the classic look
            }

            $theme = Theme::enabled()->find($blog->theme_id);

            // A Pro-only theme stops applying if the owner is no longer Pro.
            if ($theme && $theme->is_pro && ! optional($blog->user)->hasPro()) {
                return null;
            }

            return $theme;
        }

        return Theme::enabled()->where('is_default', true)->first();
    }

    /** The <link> tag for the public layout (empty string when no theme). */
    public static function tag(?Blog $blog = null): string
    {
        try {
            $theme = self::forBlog($blog);
        } catch (\Throwable $e) {
            return ''; // never break a page because of the theme tables
        }

        if (! $theme) {
            return '';
        }

        return '<link rel="stylesheet" data-theme-pack="' . e($theme->slug) . '" href="' . e($theme->cssUrl()) . '">';
    }
}
