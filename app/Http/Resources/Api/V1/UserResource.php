<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'email'           => $this->email,
            'role'            => $this->role,
            'phone'           => $this->phone,
            'merchant_status' => $this->when($this->isMerchant(), $this->merchant_status),
            'tenant'          => $this->when(
                $this->isMerchant() && $this->relationLoaded('tenant'),
                fn () => [
                    'id'     => $this->tenant->id,
                    'name'   => $this->tenant->name,
                    'status' => $this->tenant->status,
                ]
            ),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}