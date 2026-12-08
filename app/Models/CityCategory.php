<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CityCategory extends Model
{
    protected $table = 'city_categories';
    public $incrementing = false;
    protected $fillable = ['company_id','city_id','category_id','is_active'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
}
