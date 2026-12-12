<?php

namespace App\Pharmacy\Http;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The pharmacy module is only available to tenants registered as a medical store. */
class EnsurePharmacy
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->get()?->business_type === 'pharmacy', 404);

        return $next($request);
    }
}
