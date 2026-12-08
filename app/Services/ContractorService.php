<?php

namespace App\Services;

use App\Models\Contractor;
use Illuminate\Support\Facades\DB;

class ContractorService
{
    public function update(Contractor $contractor, array $data, int $actorUserId): Contractor
    {
        return DB::transaction(function () use ($contractor,$data,$actorUserId): Contractor {
            $locked = Contractor::query()->where('company_id',$contractor->company_id)
                ->whereKey($contractor->id)->lockForUpdate()->firstOrFail();
            foreach ($data as $field => $newValue) {
                $oldValue = $locked->{$field};
                if ((string) $oldValue === (string) $newValue) continue;
                DB::table('contractor_changes')->insert([
                    'company_id'=>$locked->company_id,'contractor_id'=>$locked->id,
                    'actor_user_id'=>$actorUserId,'field'=>$field,
                    'old_value'=>$oldValue === null ? null : (string) $oldValue,
                    'new_value'=>$newValue === null ? null : (string) $newValue,
                    'created_at'=>now(),
                ]);
            }
            $locked->update($data);
            return $locked;
        }, 3);
    }
}

