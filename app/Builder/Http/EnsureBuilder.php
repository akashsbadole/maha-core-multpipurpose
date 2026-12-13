<?php

namespace App\Builder\Http;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBuilder
{
    public function __construct(private readonly TenantContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->context->get()?->business_type === 'builder', 404);

        return $next($request);
    }
}
