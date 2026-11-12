<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductBatch extends Model
{
    protected $fillable = ['product_id', 'batch_number', 'expiry_date', 'initial_quantity', 'quantity', 'received_at'];

    protected $casts = ['expiry_date' => 'date', 'received_at' => 'date'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}