<?php

namespace App\Clinic\Http;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The clinic module is only available to tenants registered as a clinic. */
class EnsureClinic
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->get()?->business_type === 'clinic', 404);

        return $next($request);
    }
}
