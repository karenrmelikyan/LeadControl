<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyPolicyVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CompanyPolicyService
{
    public const DEFAULTS = [
        'personal_ttl_seconds' => 60,
        'reopen_cutoff_minutes' => 30,
        'initial_weight' => 100,
        'accept_delta' => 1,
        'personal_expiry_delta' => -3,
        'work_completion_delta' => 2,
    ];

    public function current(Company $company): CompanyPolicyVersion
    {
        $id = DB::table('company_policies')->where('company_id', $company->id)->value('current_version_id');
        return $id ? CompanyPolicyVersion::query()->where('company_id', $company->id)->findOrFail($id)
            : $this->ensureInitial($company);
    }

    public function ensureInitial(Company $company): CompanyPolicyVersion
    {
        return DB::transaction(function () use ($company): CompanyPolicyVersion {
            Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
            $id = DB::table('company_policies')->where('company_id', $company->id)->value('current_version_id');
            if ($id) return CompanyPolicyVersion::findOrFail($id);
            $version = CompanyPolicyVersion::create(array_merge(self::DEFAULTS,
                ['company_id' => $company->id, 'version' => 1]));
            DB::table('company_policies')->insert(['company_id' => $company->id,
                'current_version_id' => $version->id, 'created_at' => now(), 'updated_at' => now()]);
            return $version;
        }, 3);
    }

    public function update(Company $company, array $input, int $actorUserId): CompanyPolicyVersion
    {
        $data = Validator::make($input, [
            'personal_ttl_seconds' => ['required','integer','between:1,86400'],
            'reopen_cutoff_minutes' => ['required','integer','between:0,1440'],
            'initial_weight' => ['required','integer','between:0,100'],
            'accept_delta' => ['required','integer','between:0,100'],
            'personal_expiry_delta' => ['required','integer','between:-100,0'],
            'work_completion_delta' => ['required','integer','between:0,100'],
        ])->validate();
        return DB::transaction(function () use ($company, $data, $actorUserId): CompanyPolicyVersion {
            Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
            $current = $this->current($company);
            $version = CompanyPolicyVersion::create(array_merge($data, [
                'company_id' => $company->id,
                'version' => $current->version + 1,
                'created_by_user_id' => $actorUserId,
            ]));
            DB::table('company_policies')->where('company_id', $company->id)
                ->update(['current_version_id' => $version->id, 'updated_at' => now()]);
            return $version;
        }, 3);
    }
}
