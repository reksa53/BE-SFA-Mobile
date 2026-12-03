<?php

namespace App\Support;

use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

class InvoiceNumber
{
    public static function generate(?CarbonInterface $date = null): string
    {
        $date ??= now();

        do {
            $number = 'INV-'.$date->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Order::withTrashed()->where('order_number', $number)->exists());

        return $number;
    }
}
