<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'status'       => $this->status,
            'total_amount' => (float) $this->total_amount,
            'notes'        => $this->notes,

            // Customer info — resolved from public schema at service level
            'customer' => $this->when(isset($this->customer), $this->customer),

            // Merchant info — included in admin view
            'merchant' => $this->when(isset($this->merchant), $this->merchant),

            'items' => $this->when(
                $this->relationLoaded('items'),
                fn () => OrderItemResource::collection($this->items)
            ),

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}