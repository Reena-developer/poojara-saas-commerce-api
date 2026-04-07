<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'total_amount',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
    ];


    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function isPlaced(): bool      
    { 
        return $this->status === 'placed'; 
    }

    public function isCancelled(): bool   
    { 
        return $this->status === 'cancelled';
    }

    public function isDelivered(): bool  
    {
        return $this->status === 'delivered'; 
    }

    public static function allowedStatuses(): array
    {
        return ['placed', 'processing', 'shipped', 'delivered', 'cancelled'];
    }
}