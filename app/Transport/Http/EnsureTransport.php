<?php

namespace App\Transport\Http;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The transport module is only available to tenants registered as a transport business. */
class EnsureTransport
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->get()?->business_type === 'transport', 404);

        return $next($request);
    }
}
