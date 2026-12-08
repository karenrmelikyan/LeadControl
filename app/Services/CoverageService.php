<?php

namespace App\Services;

use App\Models\{Category, City, Contractor, ContractorCoverage, District};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CoverageService
{
    public function add(int $companyId, int $contractorId, int $cityId, int $categoryId, ?int $districtId, int $actorUserId): ContractorCoverage
    {
        return DB::transaction(function () use ($companyId,$contractorId,$cityId,$categoryId,$districtId,$actorUserId): ContractorCoverage {
            Contractor::query()->where('company_id',$companyId)->whereKey($contractorId)->lockForUpdate()->firstOrFail();
            $city = City::query()->where('company_id',$companyId)->where('is_active',true)->findOrFail($cityId);
            Category::query()->where('company_id',$companyId)->where('is_active',true)->findOrFail($categoryId);
            if (!DB::table('city_categories')->where('company_id',$companyId)->where('city_id',$cityId)
                ->where('category_id',$categoryId)->where('is_active',true)->exists()) {
                throw ValidationException::withMessages(['category_id' => __('ui.category_unavailable')]);
            }
            if ($districtId !== null) {
                District::query()->where('company_id',$companyId)->where('city_id',$city->id)
                    ->where('is_active',true)->findOrFail($districtId);
            }
            $siblings = ContractorCoverage::query()->where('company_id',$companyId)
                ->where('contractor_id',$contractorId)->where('city_id',$cityId)
                ->where('category_id',$categoryId)->lockForUpdate()->get();
            foreach ($siblings as $sibling) {
                if (!$sibling->is_active) continue;
                if ($sibling->district_id === null xor $districtId === null) {
                    throw ValidationException::withMessages(['district_id' => __('ui.coverage_conflict')]);
                }
                if ($sibling->district_id === $districtId) {
                    throw ValidationException::withMessages(['district_id' => __('ui.coverage_duplicate')]);
                }
            }
            $existing = $siblings->first(fn ($row) => $row->district_id === $districtId);
            if ($existing) {
                $existing->update(['is_active'=>true]);
                $this->audit($companyId,$contractorId,$actorUserId,null,(string) $existing->id);
                return $existing;
            }
            $coverage = ContractorCoverage::create(['company_id'=>$companyId,'contractor_id'=>$contractorId,
                'city_id'=>$cityId,'category_id'=>$categoryId,'district_id'=>$districtId,'is_active'=>true]);
            $this->audit($companyId,$contractorId,$actorUserId,null,(string) $coverage->id);
            return $coverage;
        }, 3);
    }

    public function remove(int $companyId, int $contractorId, int $coverageId, int $actorUserId): void
    {
        DB::transaction(function () use ($companyId,$contractorId,$coverageId,$actorUserId): void {
            Contractor::query()->where('company_id',$companyId)->whereKey($contractorId)->lockForUpdate()->firstOrFail();
            ContractorCoverage::query()->where('company_id',$companyId)->where('contractor_id',$contractorId)
                ->whereKey($coverageId)->lockForUpdate()->firstOrFail()->update(['is_active'=>false]);
            $this->audit($companyId,$contractorId,$actorUserId,(string) $coverageId,null);
        }, 3);
    }

    public function replace(int $companyId,int $contractorId,int $coverageId,
        int $cityId,int $categoryId,?int $districtId,int $actorUserId): ContractorCoverage
    {
        return DB::transaction(function () use ($companyId,$contractorId,$coverageId,
            $cityId,$categoryId,$districtId,$actorUserId): ContractorCoverage {
            Contractor::query()->where('company_id',$companyId)->whereKey($contractorId)
                ->lockForUpdate()->firstOrFail();
            $old = ContractorCoverage::query()->where('company_id',$companyId)
                ->where('contractor_id',$contractorId)->whereKey($coverageId)
                ->lockForUpdate()->firstOrFail();
            if (!$old->is_active) abort(404);
            if ((int)$old->city_id===$cityId && (int)$old->category_id===$categoryId
                && $old->district_id===$districtId) return $old;
            $old->update(['is_active'=>false]);
            $new=$this->add($companyId,$contractorId,$cityId,$categoryId,$districtId,$actorUserId);
            $this->audit($companyId,$contractorId,$actorUserId,(string)$old->id,(string)$new->id);
            return $new;
        }, 3);
    }

    private function audit(int $companyId,int $contractorId,int $actorUserId,?string $old,?string $new): void
    {
        DB::table('contractor_changes')->insert(['company_id'=>$companyId,'contractor_id'=>$contractorId,
            'actor_user_id'=>$actorUserId,'field'=>'coverage','old_value'=>$old,'new_value'=>$new,'created_at'=>now()]);
    }
}
