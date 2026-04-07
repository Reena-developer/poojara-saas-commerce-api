<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $table = 'public.users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'tenant_id',
        'merchant_status',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function isAdmin(): bool            { return $this->role === Role::ADMIN->value; }
    public function isMerchant(): bool         { return $this->role === Role::MERCHANT->value; }
    public function isCustomer(): bool         { return $this->role === Role::CUSTOMER->value; }
    public function isApprovedMerchant(): bool { return $this->isMerchant() && $this->merchant_status === 'approved'; }
    public function isPendingMerchant(): bool  { return $this->isMerchant() && $this->merchant_status === 'pending'; }
}