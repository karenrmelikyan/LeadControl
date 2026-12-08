<?php

namespace App\Http\Middleware;

use App\Models\CompanyMembership;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = app(TenantContext::class);
        $context->clear();
        try {
            $company = $request->route('company');
            if (!$company || $company->status !== 'active') abort(404);
            $membership = CompanyMembership::query()
                ->where('company_id', $company->id)
                ->where('user_id', $request->user()->id)
                ->where('status', 'active')->first();
            if (!$membership) abort(404);
            $context->set($company, $membership);
            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
