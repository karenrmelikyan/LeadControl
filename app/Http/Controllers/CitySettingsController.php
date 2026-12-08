<?php

namespace App\Http\Controllers;

use App\Models\{City, Company, Country};
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CitySettingsController extends Controller
{
    public function index(Company $company, TenantContext $context): View
    {
        return view('settings.cities', [
            'company'=>$context->company(),
            'cities'=>City::where('company_id',$context->company()->id)->orderBy('name')->get(),
            'countries'=>Country::where('is_active',true)->orderBy('name')->get(),
        ]);
    }

    public function store(Company $company, Request $request, TenantContext $context)
    {
        $data = $this->validated($request, $context->company()->id);
        City::create($data + ['company_id'=>$context->company()->id]);
        return redirect()->route('settings.cities', $company);
    }

    public function update(Company $company, int $city, Request $request, TenantContext $context)
    {
        $record = City::where('company_id',$context->company()->id)->findOrFail($city);
        $record->update($this->validated($request, $context->company()->id, $record->id));
        return redirect()->route('settings.cities', $company);
    }

    private function validated(Request $request, int $companyId, ?int $ignoreId = null): array
    {
        $data = Validator::make($request->all(), [
            'name'=>['required','string','max:160'],
            'slug'=>['required','string','max:120','alpha_dash:ascii','lowercase',
                Rule::unique('cities','slug')->where('company_id',$companyId)->ignore($ignoreId)],
            'country_code'=>['required',Rule::exists('countries','code')->where('is_active',true)],
            'timezone'=>['required','timezone'],
            'currency_code'=>['required','regex:/^[A-Z]{3}$/'],
            'district_required'=>['required','boolean'],
            'is_active'=>['required','boolean'],
        ])->validate();
        return $data;
    }
}
