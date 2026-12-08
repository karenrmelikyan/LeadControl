<?php

namespace App\Support;

use App\Models\Company;
use App\Models\CompanyMembership;
use LogicException;

class TenantContext
{
    private ?Company $company = null;
    private ?CompanyMembership $membership = null;

    public function set(Company $company, CompanyMembership $membership): void
    {
        if ((int) $company->id !== (int) $membership->company_id
            || $company->status !== 'active' || $membership->status !== 'active') {
            throw new LogicException('Invalid tenant context.');
        }
        $this->company = $company;
        $this->membership = $membership;
    }

    public function company(): Company
    {
        return $this->company ?? throw new LogicException('Tenant context is required.');
    }

    public function membership(): CompanyMembership
    {
        return $this->membership ?? throw new LogicException('Tenant context is required.');
    }

    public function key(string $purpose, string $identifier): string
    {
        return 'company:'.$this->company()->id.':'.$purpose.':'.$identifier;
    }

    public function scope(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('company_id', $this->company()->id);
    }

    public function storagePath(string $path): string
    {
        return 'companies/'.$this->company()->id.'/'.ltrim($path, '/');
    }

    public function clear(): void
    {
        $this->company = null;
        $this->membership = null;
    }
}
