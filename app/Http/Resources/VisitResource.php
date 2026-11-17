<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class VisitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id'          => $this->id,
            'sales_id'    => $this->sales_id,
            'visit_date'  => $this->visit_date->toDateString(),
            'status'      => $this->status,
            'note'        => $this->note,
            'reported_at' => $this->reported_at?->toIso8601String(),
            'customer'    => $this->whenLoaded('customer', fn () => [
                'id'      => $this->customer->id,
                'code'    => $this->customer->code,
                'name'    => $this->customer->name,
                'address' => $this->customer->address,
            ]),
        ];
    }
}
