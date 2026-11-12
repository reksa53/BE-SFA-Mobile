<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'owner_name' => $this->owner_name,
            'phone' => $this->phone,
            'address' => $this->address,
            'notes' => $this->notes,
            'photo_url' => $this->photo_path ? asset('storage/' . $this->photo_path) : null,
            'sales' => $this->whenLoaded('sales', fn() => ['id' => $this->sales->id, 'name' => $this->sales->name]),
        ];
    }
}
