<?php

namespace Tests\Feature;

use App\Models\{Category, City, Company, CompanyMembership, CompanyPolicyVersion, Contractor, ContractorCoverage, District, User};
use App\Services\CompanyPolicyService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BusinessConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private function owner(string $slug = 'alpha'): array
    {
        $user = User::factory()->create();
        $company = Company::create(['name'=>ucfirst($slug),'slug'=>$slug]);
        $company->memberships()->create(['user_id'=>$user->id,'role'=>CompanyMembership::OWNER,'status'=>'active']);
        return [$user,$company];
    }

    private function city(Company $company,string $slug='metro'): City
    {
        return City::create(['company_id'=>$company->id,'country_code'=>'US','name'=>'Metro',
            'slug'=>$slug,'timezone'=>'UTC','currency_code'=>'USD']);
    }

    private function category(Company $company,string $slug='service'): Category
    {
        return Category::create(['company_id'=>$company->id,'name'=>'Service','slug'=>$slug]);
    }

    private function pair(Company $company,City $city,Category $category): void
    {
        DB::table('city_categories')->insert(['company_id'=>$company->id,'city_id'=>$city->id,
            'category_id'=>$category->id,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
    }

    public function test_shared_countries_and_independent_company_cities(): void
    {
        $this->assertGreaterThan(200,DB::table('countries')->count());
        [$alice,$a] = $this->owner(); [$bob,$b] = $this->owner('beta');
        $this->actingAs($alice)->post(route('settings.cities.store',$a),[
            'name'=>'Metro','slug'=>'metro','country_code'=>'US','timezone'=>'UTC',
            'currency_code'=>'USD','district_required'=>0,'is_active'=>1])->assertRedirect();
        $this->actingAs($bob)->post(route('settings.cities.store',$b),[
            'name'=>'Metro','slug'=>'metro','country_code'=>'US','timezone'=>'UTC',
            'currency_code'=>'USD','district_required'=>0,'is_active'=>1])->assertRedirect();
        $this->assertSame(2,City::where('slug','metro')->count());
        $this->actingAs($alice)->get(route('settings.cities',$a))->assertOk()->assertSee('Metro');
        $this->get(route('settings.cities',$b))->assertNotFound();
        $this->post(route('settings.cities.store',$a),[
            'name'=>'Bad','slug'=>'bad','country_code'=>'XX','timezone'=>'UTC',
            'currency_code'=>'USD','district_required'=>0,'is_active'=>1])->assertSessionHasErrors('country_code');
    }

    public function test_district_mode_and_district_records_are_preserved(): void
    {
        [$user,$company] = $this->owner(); $city = $this->city($company);
        $this->actingAs($user)->post(route('settings.districts.store',[$company,$city->id]),[
            'name'=>'North','slug'=>'north','is_active'=>1])->assertRedirect();
        $district = District::firstOrFail();
        $this->patch(route('settings.cities.update',[$company,$city->id]),[
            'name'=>'Metro','slug'=>'metro','country_code'=>'US','timezone'=>'UTC',
            'currency_code'=>'USD','district_required'=>1,'is_active'=>1])->assertRedirect();
        $this->assertTrue($city->fresh()->district_required);
        $this->patch(route('settings.cities.update',[$company,$city->id]),[
            'name'=>'Metro','slug'=>'metro','country_code'=>'US','timezone'=>'UTC',
            'currency_code'=>'USD','district_required'=>0,'is_active'=>1])->assertRedirect();
        $this->assertFalse($city->fresh()->district_required);
        $this->assertDatabaseHas('districts',['id'=>$district->id,'is_active'=>1]);
        $this->patch(route('settings.districts.update',[$company,$city->id,$district->id]),[
            'name'=>'North updated','slug'=>'north','is_active'=>0])->assertRedirect();
        $this->assertDatabaseHas('districts',['id'=>$district->id,'name'=>'North updated','is_active'=>0]);
    }

    public function test_category_availability_is_company_and_city_scoped(): void
    {
        [$user,$company]=$this->owner(); $city=$this->city($company);
        $this->actingAs($user)->post(route('settings.categories.store',$company),[
            'name'=>'Custom work','slug'=>'custom-work','is_active'=>1])->assertRedirect();
        $category=Category::firstOrFail();
        $this->put(route('settings.categories.availability',[$company,$category->id,$city->id]),
            ['is_active'=>1])->assertRedirect();
        $this->assertDatabaseHas('city_categories',['company_id'=>$company->id,
            'city_id'=>$city->id,'category_id'=>$category->id,'is_active'=>1]);
        $category->update(['is_active'=>false]);
        $this->put(route('settings.categories.availability',[$company,$category->id,$city->id]),
            ['is_active'=>1])->assertSessionHasErrors('is_active');
        $this->put(route('settings.categories.availability',[$company,$category->id,$city->id]),
            ['is_active'=>0])->assertRedirect();
        $this->assertDatabaseHas('city_categories',['company_id'=>$company->id,
            'city_id'=>$city->id,'category_id'=>$category->id,'is_active'=>0]);
    }

    public function test_contractor_manual_controls_and_audit(): void
    {
        [$user,$company]=$this->owner();
        $this->actingAs($user)->post(route('settings.contractors.store',$company),
            ['display_name'=>'Morgan'])->assertRedirect();
        $contractor=Contractor::firstOrFail();
        $this->assertSame(100,$contractor->distribution_weight);
        $route=route('settings.contractors.update',[$company,$contractor->public_id]);
        $this->patch($route,['display_name'=>'Morgan','is_active'=>0,'is_available'=>0,
            'distribution_pool'=>'reserve','distribution_weight'=>37,'notification_locale'=>'en'])->assertRedirect();
        $this->assertDatabaseHas('contractors',['id'=>$contractor->id,'is_active'=>0,
            'is_available'=>0,'distribution_pool'=>'reserve','distribution_weight'=>37]);
        $this->assertDatabaseHas('contractor_changes',['company_id'=>$company->id,
            'contractor_id'=>$contractor->id,'field'=>'distribution_weight','old_value'=>'100','new_value'=>'37']);
        $this->patch($route,['display_name'=>'Morgan','is_active'=>1,'is_available'=>1,
            'distribution_pool'=>'main','distribution_weight'=>101])->assertSessionHasErrors('distribution_weight');
        $this->assertSame(37,$contractor->fresh()->distribution_weight);
        [$otherUser,$other]=$this->owner('beta');
        $this->actingAs($otherUser)->get(route('settings.contractors.show',[$other,$contractor->public_id]))->assertNotFound();
    }

    public function test_coverage_full_city_districts_duplicates_and_cross_tenant_rejection(): void
    {
        [$user,$company]=$this->owner(); $city=$this->city($company); $otherCity=$this->city($company,'other');
        $category=$this->category($company); $otherCategory=$this->category($company,'other-service');
        $this->pair($company,$city,$category); $this->pair($company,$otherCity,$otherCategory);
        $district=District::create(['company_id'=>$company->id,'city_id'=>$city->id,'name'=>'North','slug'=>'north']);
        $wrongDistrict=District::create(['company_id'=>$company->id,'city_id'=>$otherCity->id,'name'=>'South','slug'=>'south']);
        $contractor=Contractor::create(['company_id'=>$company->id,'display_name'=>'Morgan']);
        $this->actingAs($user);
        $url=route('settings.coverage.store',[$company,$contractor->public_id]);
        $this->post($url,['pair'=>$city->id.':'.$category->id,'district_id'=>$district->id])->assertRedirect();
        $this->post($url,['pair'=>$city->id.':'.$category->id,'district_id'=>$district->id])->assertSessionHasErrors('district_id');
        $this->post($url,['pair'=>$city->id.':'.$category->id])->assertSessionHasErrors('district_id');
        $this->post($url,['pair'=>$city->id.':'.$category->id,'district_id'=>$wrongDistrict->id])->assertNotFound();
        $this->post($url,['pair'=>$city->id.':'.$otherCategory->id])->assertSessionHasErrors('category_id');
        $this->post($url,['pair'=>$otherCity->id.':'.$otherCategory->id])->assertRedirect();
        $this->assertSame(2,ContractorCoverage::where('company_id',$company->id)->where('is_active',true)->count());
        $first=ContractorCoverage::where('district_id',$district->id)->firstOrFail();
        $this->delete(route('settings.coverage.remove',[$company,$contractor->public_id,$first->id]))->assertRedirect();
        $this->post($url,['pair'=>$city->id.':'.$category->id])->assertRedirect();
        $this->assertDatabaseHas('contractor_coverages',['company_id'=>$company->id,
            'contractor_id'=>$contractor->id,'city_id'=>$city->id,'category_id'=>$category->id,
            'district_id'=>null,'is_active'=>1]);
        $full=ContractorCoverage::where('company_id',$company->id)->where('city_id',$city->id)
            ->whereNull('district_id')->firstOrFail();
        $editRoute=route('settings.coverage.update',[$company,$contractor->public_id,$full->id]);
        $this->patch($editRoute,['pair'=>$city->id.':'.$category->id,
            'district_id'=>$wrongDistrict->id])->assertNotFound();
        $this->assertTrue($full->fresh()->is_active);
        $this->patch($editRoute,['pair'=>$city->id.':'.$category->id,
            'district_id'=>$district->id])->assertRedirect();
        $this->assertFalse($full->fresh()->is_active);
        $this->assertTrue($first->fresh()->is_active);
        [$otherUser,$other]=$this->owner('beta');
        $this->actingAs($otherUser)->post(route('settings.coverage.store',[$other,$contractor->public_id]),
            ['pair'=>$city->id.':'.$category->id])->assertNotFound();
        $this->assertSame(1,DB::table('contractor_coverages')->where('company_id',$company->id)
            ->where('contractor_id',$contractor->id)->where('city_id',$city->id)
            ->whereNull('district_id')->count());
    }

    public function test_policy_versions_defaults_validation_and_immutability(): void
    {
        [$user,$company]=$this->owner(); [$otherUser,$other]=$this->owner('beta');
        $service=app(CompanyPolicyService::class);
        $initial=$service->current($company);
        $this->assertSame(CompanyPolicyService::DEFAULTS,$initial->only(array_keys(CompanyPolicyService::DEFAULTS)));
        $this->assertSame(1,$service->current($other)->version);
        $data=CompanyPolicyService::DEFAULTS;
        $data['personal_ttl_seconds']=90;
        $data['initial_weight']=25;
        $this->actingAs($user)->put(route('settings.policy.update',$company),$data)->assertRedirect();
        $this->assertSame(2,$service->current($company)->version);
        $this->assertSame(60,$initial->fresh()->personal_ttl_seconds);
        $this->assertSame(60,$service->current($other)->personal_ttl_seconds);
        $this->post(route('settings.contractors.store',$company),['display_name'=>'New contractor'])->assertRedirect();
        $this->assertSame(25,Contractor::where('company_id',$company->id)->firstOrFail()->distribution_weight);
        $bad=$data; $bad['accept_delta']=101;
        $this->put(route('settings.policy.update',$company),$bad)->assertSessionHasErrors('accept_delta');
        $this->assertSame(2,CompanyPolicyVersion::where('company_id',$company->id)->count());
        $this->actingAs($otherUser)->put(route('settings.policy.update',$company),$data)->assertNotFound();
        $this->expectException(\LogicException::class);
        $initial->update(['personal_ttl_seconds'=>500]);
    }

    public function test_viewer_cannot_mutate_settings_and_revoked_owner_loses_access(): void
    {
        [$owner,$company]=$this->owner(); $viewer=User::factory()->create();
        $company->memberships()->create(['user_id'=>$viewer->id,'role'=>'viewer','status'=>'active']);
        $this->actingAs($viewer)->get(route('settings.cities',$company))->assertForbidden();
        $this->post(route('settings.contractors.store',$company),['display_name'=>'Bad'])->assertForbidden();
        $this->actingAs($owner)->get(route('settings.cities',$company))->assertOk();
        $company->memberships()->where('user_id',$owner->id)->update(['status'=>'disabled']);
        $this->get(route('settings.cities',$company))->assertNotFound();
    }

    public function test_owner_can_render_every_management_screen(): void
    {
        [$user,$company]=$this->owner(); $city=$this->city($company);
        $category=$this->category($company); $this->pair($company,$city,$category);
        $contractor=Contractor::create(['company_id'=>$company->id,'display_name'=>'Morgan']);
        $this->actingAs($user);
        $this->get(route('settings.cities',$company))->assertOk()->assertSee('Cities');
        $this->get(route('settings.districts',[$company,$city->id]))->assertOk()->assertSee('Districts');
        $this->get(route('settings.categories',$company))->assertOk()->assertSee('Categories');
        $this->get(route('settings.contractors',$company))->assertOk()->assertSee('Contractors');
        $this->get(route('settings.contractors.show',[$company,$contractor->public_id]))->assertOk()->assertSee('Morgan');
        $this->get(route('settings.policy',$company))->assertOk()->assertSee('60');
        $this->get(route('companies.workspace',$company))->assertOk()->assertSee('Settings');
    }

    public function test_database_constraints_reject_cross_company_coverage_and_duplicate_full_city(): void
    {
        [$user,$company]=$this->owner(); [$otherUser,$other]=$this->owner('beta');
        $city=$this->city($company); $category=$this->category($company); $this->pair($company,$city,$category);
        $contractor=Contractor::create(['company_id'=>$company->id,'display_name'=>'Morgan']);
        DB::table('contractor_coverages')->insert(['company_id'=>$company->id,'contractor_id'=>$contractor->id,
            'city_id'=>$city->id,'category_id'=>$category->id,'district_id'=>null,'is_active'=>true,
            'created_at'=>now(),'updated_at'=>now()]);
        try {
            DB::table('contractor_coverages')->insert(['company_id'=>$company->id,'contractor_id'=>$contractor->id,
                'city_id'=>$city->id,'category_id'=>$category->id,'district_id'=>null,'is_active'=>true,
                'created_at'=>now(),'updated_at'=>now()]);
            $this->fail('Duplicate full-city coverage was accepted');
        } catch (QueryException $exception) { $this->assertSame('23000',$exception->getCode()); }
        $otherCity=$this->city($company,'other');
        $wrongDistrict=District::create(['company_id'=>$company->id,'city_id'=>$otherCity->id,
            'name'=>'Other district','slug'=>'other-district']);
        try {
            DB::table('contractor_coverages')->insert(['company_id'=>$company->id,'contractor_id'=>$contractor->id,
                'city_id'=>$city->id,'category_id'=>$category->id,'district_id'=>$wrongDistrict->id,'is_active'=>true,
                'created_at'=>now(),'updated_at'=>now()]);
            $this->fail('A district from another city was accepted');
        } catch (QueryException $exception) { $this->assertSame('23000',$exception->getCode()); }
        try {
            DB::table('contractor_coverages')->insert(['company_id'=>$other->id,'contractor_id'=>$contractor->id,
                'city_id'=>$city->id,'category_id'=>$category->id,'district_id'=>null,'is_active'=>true,
                'created_at'=>now(),'updated_at'=>now()]);
            $this->fail('Cross-company coverage was accepted');
        } catch (QueryException $exception) { $this->assertSame('23000',$exception->getCode()); }
    }
}
