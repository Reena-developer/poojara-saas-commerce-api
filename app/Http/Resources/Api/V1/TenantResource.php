<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'name'       => $this->name,
            'schema_name'=> $this->schema_name,
            'status'     => $this->status,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}