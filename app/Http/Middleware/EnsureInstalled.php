<?php

namespace App\Http\Middleware;

use App\Support\Installer;
use Closure;
use Illuminate\Http\Request;

/**
 * Runs first on every web request.
 *  - Not installed  -> everything goes to /install (using file sessions + a temporary key).
 *  - Installed      -> /install returns 404.
 */
class EnsureInstalled
{
    public function handle(Request $request, Closure $next)
    {
        $onInstaller = $request->is('install', 'install/*');

        if (Installer::installed()) {
            abort_if($onInstaller, 404);

            return $next($request);
        }

        // The database and APP_KEY do not exist yet, so keep the wizard independent of both.
        config([
            'session.driver' => 'file',
            'cache.default'  => 'file',
        ]);
        // Fresh servers have no APP_URL yet; treat whatever host is being used as "ours"
        // so the custom-domain middleware doesn't try to look it up in a database that isn't there.
        config(['devnotes.main_hosts' => array_values(array_unique(array_merge(
            (array) config('devnotes.main_hosts', []),
            [$request->getHost()]
        )))]);

        if (blank(config('app.key'))) {
            config(['app.key' => Installer::temporaryKey()]);
        }

        if (! $onInstaller) {
            return redirect('/install');
        }

        return $next($request);
    }
}
