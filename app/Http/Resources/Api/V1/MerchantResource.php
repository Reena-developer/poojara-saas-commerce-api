<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MerchantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'email'           => $this->email,
            'phone'           => $this->phone,
            'merchant_status' => $this->merchant_status,
            'tenant'          => $this->when(
                $this->relationLoaded('tenant'),
                fn () => new TenantResource($this->tenant)
            ),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}