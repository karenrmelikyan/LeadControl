<?php

namespace App\Http\Controllers;

use App\Models\{Category, City, Company, Contractor, ContractorCoverage, District};
use App\Services\{CompanyPolicyService, ContractorService, CoverageService};
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContractorSettingsController extends Controller
{
    private function contractor(TenantContext $context,string $contractor): Contractor
    {
        return Contractor::where('company_id',$context->company()->id)
            ->where('public_id',$contractor)->firstOrFail();
    }

    public function index(Company $company,TenantContext $context): View
    {
        return view('settings.contractors', ['company'=>$context->company(),
            'contractors'=>Contractor::where('company_id',$context->company()->id)
                ->orderBy('display_name')->get()]);
    }

    public function store(Company $company,Request $request,TenantContext $context,CompanyPolicyService $policies)
    {
        $data = Validator::make($request->all(),[
            'display_name'=>['required','string','max:160'],
        ])->validate();
        $record = Contractor::create($data + ['company_id'=>$context->company()->id,
            'distribution_weight'=>$policies->current($context->company())->initial_weight]);
        return redirect()->route('settings.contractors.show',[$company,$record->public_id]);
    }

    public function show(Company $company,string $contractor,TenantContext $context): View
    {
        $record = $this->contractor($context,$contractor);
        $id = $context->company()->id;
        $coverages = ContractorCoverage::where('company_id',$id)
            ->where('contractor_id',$record->id)->where('is_active',true)->orderBy('city_id')->get();
        $cities = City::where('company_id',$id)->get()->keyBy('id');
        $categories = Category::where('company_id',$id)->get()->keyBy('id');
        $districts = District::where('company_id',$id)->get()->keyBy('id');
        $validPairs = DB::table('city_categories')->where('city_categories.company_id',$id)
            ->where('city_categories.is_active',true)
            ->join('cities',function ($join) use ($id) { $join->on('cities.id','=','city_categories.city_id')->where('cities.company_id','=',$id)->where('cities.is_active','=',true); })
            ->join('categories',function ($join) use ($id) { $join->on('categories.id','=','city_categories.category_id')->where('categories.company_id','=',$id)->where('categories.is_active','=',true); })
            ->select('city_categories.city_id','city_categories.category_id','cities.name as city_name','categories.name as category_name')
            ->orderBy('cities.name')->orderBy('categories.name')->get();
        return view('settings.contractor',compact('company','record','coverages','cities','categories','districts','validPairs'));
    }

    public function update(Company $company,string $contractor,Request $request,TenantContext $context,ContractorService $service)
    {
        $record = $this->contractor($context,$contractor);
        $data = Validator::make($request->all(),[
            'display_name'=>['required','string','max:160'],
            'is_active'=>['required','boolean'],
            'is_available'=>['required','boolean'],
            'distribution_pool'=>['required',Rule::in(['main','reserve'])],
            'distribution_weight'=>['required','integer','between:0,100'],
            'notification_locale'=>['nullable','string','max:16'],
        ])->validate();
        $service->update($record,$data,$request->user()->id);
        return redirect()->route('settings.contractors.show',[$company,$contractor]);
    }

    public function addCoverage(Company $company,string $contractor,Request $request,TenantContext $context,CoverageService $service)
    {
        $record = $this->contractor($context,$contractor);
        $data = Validator::make($request->all(),[
            'pair'=>['required','regex:/^[0-9]+:[0-9]+$/'],
            'district_id'=>['nullable','integer'],
        ])->validate();
        [$cityId,$categoryId] = array_map('intval',explode(':',$data['pair']));
        $service->add($context->company()->id,$record->id,$cityId,
            $categoryId,isset($data['district_id']) ? (int) $data['district_id'] : null,
            $request->user()->id);
        return redirect()->route('settings.contractors.show',[$company,$contractor]);
    }

    public function removeCoverage(Company $company,string $contractor,int $coverage,Request $request,TenantContext $context,CoverageService $service)
    {
        $record = $this->contractor($context,$contractor);
        $service->remove($context->company()->id,$record->id,$coverage,$request->user()->id);
        return redirect()->route('settings.contractors.show',[$company,$contractor]);
    }

    public function updateCoverage(Company $company,string $contractor,int $coverage,Request $request,TenantContext $context,CoverageService $service)
    {
        $record=$this->contractor($context,$contractor);
        $data=Validator::make($request->all(),[
            'pair'=>['required','regex:/^[0-9]+:[0-9]+$/'],
            'district_id'=>['nullable','integer'],
        ])->validate();
        [$cityId,$categoryId]=array_map('intval',explode(':',$data['pair']));
        $service->replace($context->company()->id,$record->id,$coverage,$cityId,$categoryId,
            isset($data['district_id']) ? (int)$data['district_id'] : null,$request->user()->id);
        return redirect()->route('settings.contractors.show',[$company,$contractor]);
    }
}
