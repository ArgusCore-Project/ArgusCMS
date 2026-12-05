<?php

namespace App\Http\Middleware;

use App\Support\Install;
use Closure;
use Illuminate\Http\Request;

/** Until the setup wizard has finished, every page leads to it; afterwards the wizard is gone. */
class RequireInstall
{
    public function handle(Request $request, Closure $next)
    {
        $wizard = $request->is('install', 'install/*');
        if (! Install::done() && ! $wizard && ! $request->is('theme/*', 'up')) {
            return redirect('/install');
        }
        if (Install::done() && $wizard) {
            abort(404);
        }
        return $next($request);
    }
}
