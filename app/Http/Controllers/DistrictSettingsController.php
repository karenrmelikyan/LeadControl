<?php

namespace App\Http\Controllers;

use App\Models\{City, Company, District};
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DistrictSettingsController extends Controller
{
    private function city(TenantContext $context, int $city): City
    {
        return City::where('company_id',$context->company()->id)->findOrFail($city);
    }

    public function index(Company $company, int $city, TenantContext $context): View
    {
        $record = $this->city($context,$city);
        return view('settings.districts', ['company'=>$context->company(),'city'=>$record,
            'districts'=>District::where('company_id',$context->company()->id)
                ->where('city_id',$record->id)->orderBy('name')->get()]);
    }

    public function store(Company $company, int $city, Request $request, TenantContext $context)
    {
        $record = $this->city($context,$city);
        $data = $this->validated($request,$context->company()->id,$record->id);
        District::create($data + ['company_id'=>$context->company()->id,'city_id'=>$record->id]);
        return redirect()->route('settings.districts',[$company,$record->id]);
    }

    public function update(Company $company, int $city, int $district, Request $request, TenantContext $context)
    {
        $record = $this->city($context,$city);
        $item = District::where('company_id',$context->company()->id)->where('city_id',$record->id)->findOrFail($district);
        $item->update($this->validated($request,$context->company()->id,$record->id,$item->id));
        return redirect()->route('settings.districts',[$company,$record->id]);
    }

    private function validated(Request $request,int $companyId,int $cityId,?int $ignoreId=null): array
    {
        return Validator::make($request->all(),[
            'name'=>['required','string','max:160'],
            'slug'=>['required','string','max:120','alpha_dash:ascii','lowercase',
                Rule::unique('districts','slug')->where('company_id',$companyId)->where('city_id',$cityId)->ignore($ignoreId)],
            'is_active'=>['required','boolean'],
        ])->validate();
    }
}
