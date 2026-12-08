<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class CompanyPolicyVersion extends Model
{
    protected $fillable = ['company_id','version','personal_ttl_seconds','reopen_cutoff_minutes',
        'initial_weight','accept_delta','personal_expiry_delta','work_completion_delta','created_by_user_id'];
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Policy versions are immutable.'));
        static::deleting(fn () => throw new LogicException('Policy versions are immutable.'));
    }
}
