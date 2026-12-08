<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractorCoverage extends Model
{
    protected $fillable = ['company_id','contractor_id','city_id','category_id','district_id','is_active'];
    protected function casts(): array { return ['is_active'=>'boolean','district_id'=>'integer']; }
}
