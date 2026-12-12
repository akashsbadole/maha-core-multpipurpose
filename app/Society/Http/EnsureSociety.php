<?php

namespace App\Society\Http;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The society module is only available to tenants registered as a housing society. */
class EnsureSociety
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->get()?->business_type === 'society', 404);

        return $next($request);
    }
}
