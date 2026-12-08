<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\CompanyPolicyService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PolicySettingsController extends Controller
{
    public function index(Company $company,TenantContext $context,CompanyPolicyService $service): View
    {
        return view('settings.policy',['company'=>$context->company(),
            'policy'=>$service->current($context->company())]);
    }

    public function update(Company $company,Request $request,TenantContext $context,CompanyPolicyService $service)
    {
        $service->update($context->company(),$request->all(),$request->user()->id);
        return redirect()->route('settings.policy',$company);
    }
}
