<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyMembership extends Model
{
    public const OWNER = 'owner';
    public const MANAGER = 'manager';
    public const VIEWER = 'viewer';

    protected $fillable = ['company_id', 'user_id', 'role', 'status', 'joined_at', 'ended_at'];

    protected function casts(): array
    {
        return ['joined_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
