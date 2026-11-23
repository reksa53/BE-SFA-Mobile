<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'           => $this->id,
            'order_number' => $this->order_number,
            'status'       => $this->status,
            'notes'        => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'created_at'   => $this->created_at,
            'reviewed_at'  => $this->reviewed_at,
            'customer'     => ['id' => $this->customer?->id, 'name' => $this->customer?->name],
            'sales'        => ['id' => $this->sales?->id, 'name' => $this->sales?->name],
            'items'        => $this->items->map(fn($i) => [
                'product_name' => $i->product_name,
                'unit_price'   => (int) $i->unit_price,
                'quantity'     => $i->quantity,
                'subtotal'     => (int) ($i->unit_price * $i->quantity),
                'product_id'   => $i->product_id,
            ]),
            'total'        => $this->total,
        ];
    }
}
