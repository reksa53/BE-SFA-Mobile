<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Str;

class InvoiceNumber
{
    public static function generate(): string
    {
        do {
            $number = 'INV-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Order::withTrashed()->where('order_number', $number)->exists());

        return $number;
    }
}

