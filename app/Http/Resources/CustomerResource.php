<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'         => $this->id,
            'code'       => $this->code,
            'name'       => $this->name,
            'owner_name' => $this->owner_name,
            'phone'      => $this->phone,
            'address'    => $this->address,
            'notes'      => $this->notes,
            'photo_url'  => $this->photo_path ? asset('storage/' . $this->photo_path) : null,
            'sales_id'   => $this->assigned_sales_id,
            'visit_day'  => $this->visit_day,
            // null kalau toko belum punya sales
            'sales'      => $this->whenLoaded('sales', fn () => $this->sales ? [
                'id'   => $this->sales->id,
                'name' => $this->sales->name,
            ] : null),
        ];
    }
}