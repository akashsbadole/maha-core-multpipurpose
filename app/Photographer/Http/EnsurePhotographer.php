<?php

namespace App\Photographer\Http;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The photographer module is only available to tenants registered as a photography studio. */
class EnsurePhotographer
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->get()?->business_type === 'photographer', 404);

        return $next($request);
    }
}
