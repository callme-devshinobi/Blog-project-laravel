<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Blog;
use Illuminate\Support\Facades\View;
use App\Models\ActivityLog;
use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        \Illuminate\Database\Schema\Builder::defaultStringLength(191);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! \App\Support\Installer::installed()) {
            return;
        }
        // Load the plan and Paystack settings saved in the admin panel (they override .env)
        \App\Support\PlanSettings::apply();
        \App\Support\SiteSettings::apply();
        \App\Support\MailSettings::apply();
        \App\Support\PaypalSettings::apply();
        // ---------- Shared view data ----------
        View::composer('*', function ($view) {
            $onCustomDomain = app()->bound('customDomainBlog');
            $blog = $onCustomDomain ? app('customDomainBlog') : request()->route('blog');
            $isBlog = $blog instanceof Blog;

            $view->with('currentBlog', $isBlog ? $blog : null);
            $view->with('base', ($isBlog && ! $onCustomDomain) ? '/@' . $blog->subdomain : '');

            // empty on the main site; the main site's address on a custom domain
            $view->with('mainUrl', $onCustomDomain ? rtrim(config('app.url'), '/') : '');
        });

        // ---------- Activity log ----------
        Event::listen(Login::class, fn (Login $e) =>
            ActivityLog::record('auth.login', $e->user->name . ' signed in', $e->user));

        User::created(fn (User $u) =>
            ActivityLog::record('user.created', 'New account: ' . $u->name, $u));

        Blog::created(fn (Blog $b) =>
            ActivityLog::record('blog.created', 'New blog: ' . $b->title . ' (@' . $b->subdomain . ')', $b));

        Post::created(fn (Post $p) =>
            ActivityLog::record('post.created', 'Post "' . $p->title . '" created as ' . $p->status, $p));

        Post::updated(function (Post $p) {
            if ($p->wasChanged('status')) {
                ActivityLog::record('post.status', 'Post "' . $p->title . '" is now ' . $p->status, $p);
            }
        });

        Post::deleted(fn (Post $p) =>
            ActivityLog::record('post.deleted', 'Post "' . $p->title . '" was deleted', $p));

                    // the reset email, in your site's own words
        ResetPassword::toMailUsing(function ($user, string $token) {
            $url     = url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false));
            $minutes = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');
            $site    = config('devnotes.site.name');

            return (new MailMessage)
                ->subject('Reset your ' . $site . ' password')
                ->greeting('Hi ' . $user->name . ',')
                ->line('We got a request to reset the password for your ' . $site . ' account.')
                ->action('Choose a new password', $url)
                ->line('This link works for ' . $minutes . ' minutes.')
                ->line('If you didn\'t ask for this, you can ignore this email. Your password stays the same.')
                ->salutation('— ' . $site);
        });

        Event::listen(PasswordReset::class, fn (PasswordReset $e) =>
            ActivityLog::record('auth.password_reset', $e->user->name . ' reset their password', $e->user));
    }
}