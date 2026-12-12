<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Settings and staff management are for the business owner only (compat: or holders of settings.manage). */
class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->is_active && ($user->role === 'owner' || $user->hasPermission('settings.manage')),
            403
        );

        return $next($request);
    }
}
