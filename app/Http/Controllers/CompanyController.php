<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Support\TenantContext;
use App\Services\CompanyPolicyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $companies = Company::query()->where('status', 'active')
            ->whereHas('memberships', fn ($query) => $query->where('user_id', $request->user()->id)
                ->where('status', 'active'))->orderBy('name')->get();
        return view('companies.index', compact('companies'));
    }

    public function create(): View { return view('companies.create'); }

    public function store(Request $request, CompanyPolicyService $policies): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'alpha_dash:ascii', 'lowercase', 'max:100', Rule::unique('companies', 'slug')],
        ]);
        $company = DB::transaction(function () use ($data, $request, $policies): Company {
            $company = Company::create($data);
            $company->memberships()->create([
                'user_id' => $request->user()->id,
                'role' => CompanyMembership::OWNER,
                'status' => 'active', 'joined_at' => now(),
            ]);
            $policies->ensureInitial($company);
            return $company;
        });
        return redirect()->route('companies.workspace', $company);
    }

    public function workspace(Company $company, TenantContext $context): View
    {
        return view('companies.workspace', ['company' => $context->company(), 'membership' => $context->membership()]);
    }

    public function select(Company $company): RedirectResponse
    {
        return redirect()->route('companies.workspace', $company);
    }
}
