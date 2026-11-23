<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Services\Cloudinary;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'sku'            => $this->sku,
            'name'           => $this->name,
            'brand'          => $this->brand,
            'category'       => $this->category,
            'unit'           => $this->unit,
            'price'          => $this->price,
            'photo_url'      => Cloudinary::url($this->photo_path),
            'is_active'      => $this->is_active,
            'stock'          => (int) ($this->stock ?? 0),
            'nearest_expiry' => $this->nearest_expiry,
            'batches'        => $this->whenLoaded('batches', fn () => $this->batches->map(fn ($b) => [
                'id'               => $b->id,
                'batch_number'     => $b->batch_number,
                'expiry_date'      => $b->expiry_date?->toDateString(),
                'initial_quantity' => $b->initial_quantity,
                'quantity'         => $b->quantity,
                'received_at'      => $b->received_at->toDateString(),
            ])),
        ];
    }
}