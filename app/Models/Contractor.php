<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Contractor extends Model
{
    protected $fillable = ['company_id','display_name','is_active','is_available',
        'distribution_pool','distribution_weight','notification_locale'];
    protected function casts(): array { return ['is_active'=>'boolean','is_available'=>'boolean','distribution_weight'=>'integer']; }
    protected static function booted(): void
    {
        static::creating(fn (self $contractor) => $contractor->public_id ??= (string) Str::ulid());
    }
    public function coverages(): HasMany { return $this->hasMany(ContractorCoverage::class); }
}
