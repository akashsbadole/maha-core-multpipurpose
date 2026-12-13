<?php

namespace App\Tailor\Http;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The tailor module is only available to tenants registered as a tailor. */
class EnsureTailor
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->get()?->business_type === 'tailor', 404);

        return $next($request);
    }
}
