<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    protected $fillable = ['company_id','country_code','name','slug','timezone','currency_code','district_required','is_active'];
    protected function casts(): array { return ['district_required'=>'boolean','is_active'=>'boolean']; }
    public function districts(): HasMany { return $this->hasMany(District::class); }
}
