<?php

namespace App\Retail\Http;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The retail module is only available to tenants registered as a shop / trading business. */
class EnsureRetail
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->get()?->business_type === 'retail', 404);

        return $next($request);
    }
}
