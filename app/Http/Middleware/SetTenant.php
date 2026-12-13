<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenant
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tenant = $user?->tenant;

        abort_if($tenant === null, 403);
        abort_if(! $user->is_active || ! $tenant->is_active, 403);
        abort_if($tenant->isTrialExpired(), 403, __('messages.trial_expired'));

        $this->context->set($tenant);
        view()->share('tenant', $tenant);

        return $next($request);
    }
}
