<?php

namespace App\Http\Controllers;

use App\Models\{Category, City, Company};
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategorySettingsController extends Controller
{
    public function index(Company $company, TenantContext $context): View
    {
        $id = $context->company()->id;
        return view('settings.categories', ['company'=>$context->company(),
            'categories'=>Category::where('company_id',$id)->orderBy('name')->get(),
            'cities'=>City::where('company_id',$id)->orderBy('name')->get(),
            'availability'=>DB::table('city_categories')->where('company_id',$id)->get()
                ->keyBy(fn ($row) => $row->city_id.':'.$row->category_id)]);
    }

    public function store(Company $company, Request $request, TenantContext $context)
    {
        Category::create($this->validated($request,$context->company()->id)
            + ['company_id'=>$context->company()->id]);
        return redirect()->route('settings.categories',$company);
    }

    public function update(Company $company,int $category,Request $request,TenantContext $context)
    {
        $record = Category::where('company_id',$context->company()->id)->findOrFail($category);
        $record->update($this->validated($request,$context->company()->id,$record->id));
        return redirect()->route('settings.categories',$company);
    }

    public function availability(Company $company,int $category,int $city,Request $request,TenantContext $context)
    {
        $id = $context->company()->id;
        $enabled = Validator::make($request->all(),['is_active'=>['required','boolean']])->validate()['is_active'];
        $categoryRecord = Category::where('company_id',$id)->findOrFail($category);
        $cityRecord = City::where('company_id',$id)->findOrFail($city);
        if ($enabled && (!$categoryRecord->is_active || !$cityRecord->is_active)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['is_active'=>__('ui.inactive_combination')]);
        }
        DB::table('city_categories')->upsert([['company_id'=>$id,'city_id'=>$city,
            'category_id'=>$category,'is_active'=>$enabled,'created_at'=>now(),'updated_at'=>now()]],
            ['company_id','city_id','category_id'],['is_active','updated_at']);
        return redirect()->route('settings.categories',$company);
    }

    private function validated(Request $request,int $companyId,?int $ignoreId=null): array
    {
        return Validator::make($request->all(),[
            'name'=>['required','string','max:160'],
            'slug'=>['required','string','max:120','alpha_dash:ascii','lowercase',
                Rule::unique('categories','slug')->where('company_id',$companyId)->ignore($ignoreId)],
            'is_active'=>['required','boolean'],
        ])->validate();
    }
}
