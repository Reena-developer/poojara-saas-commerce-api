<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'product_id' => $this->product_id,
            'product'    => $this->when(
                $this->relationLoaded('product'),
                fn () => [
                    'id'   => $this->product->id,
                    'name' => $this->product->name,
                    'sku'  => $this->product->sku,
                ]
            ),
            'quantity'   => $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'subtotal'   => (float) $this->subtotal,
        ];
    }
}