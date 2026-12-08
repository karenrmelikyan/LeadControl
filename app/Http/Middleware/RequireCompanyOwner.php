<?php

namespace App\Http\Middleware;

use App\Models\CompanyMembership;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireCompanyOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(TenantContext::class)->membership()->role !== CompanyMembership::OWNER) {
            abort(403);
        }
        return $next($request);
    }
}
