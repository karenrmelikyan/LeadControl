<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    protected $fillable = ['company_id','city_id','name','slug','is_active'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
}
