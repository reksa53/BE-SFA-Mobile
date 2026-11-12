<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = ['sku', 'name', 'brand', 'category', 'unit', 'price', 'photo_path', 'is_active'];

    protected $casts = ['price' => 'integer', 'is_active' => 'boolean'];

    public function batches()
    {
        return $this->hasMany(ProductBatch::class);
    }

    // stok = jumlah sisa batch belum expired; nearest_expiry = expired terdekat dari batch yang masih berisi
    public function scopeWithStock(Builder $q): Builder
    {
        $notExpired = fn ($b) => $b->where(fn ($w) => $w
            ->whereNull('expiry_date')
            ->orWhere('expiry_date', '>=', today()->toDateString()));

        return $q
            ->withSum(['batches as stock' => $notExpired], 'quantity')
            ->withMin(['batches as nearest_expiry' => fn ($b) => $notExpired($b)->where('quantity', '>', 0)], 'expiry_date');
    }

    // pakai ejaan yang sudah ada ("indomie" -> "Indomie"); kosong -> null
    // shortcut: bergantung collation *_ci (default MySQL Laravel), ganti LOWER() bila pindah DB
    public static function canon(string $col, ?string $val): ?string
    {
        $val = trim((string) $val);

        return $val === '' ? null : (static::withTrashed()->where($col, $val)->value($col) ?? $val);
    }
}