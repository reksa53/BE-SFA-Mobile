<?php

namespace App\Models;

use App\Exceptions\InsufficientStockException;
use App\Support\InvoiceNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonInterface;

class Order extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'sales_id',
        'status',
        'notes',
        'order_number',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected $casts = ['reviewed_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function sales()
    {
        return $this->belongsTo(User::class, 'sales_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getTotalAttribute(): int
    {
        return $this->items->sum(fn($i) => $i->unit_price * $i->quantity);
    }

    // Manager lihat semua, Sales hanya miliknya (sama pola dengan Customer::visibleTo)
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->role === 'manager' ? $q : $q->where('sales_id', $user->id);
    }

    public function scopeStatus(Builder $q, ?string $status): Builder
    {
        return $q->when($status, fn($q, $s) => $q->where('status', $s));
    }

    public function scopePeriod(Builder $q, ?string $period): Builder
    {
        return match ($period) {
            'hari'   => $q->whereDate('created_at', today()),
            'minggu' => $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
            'bulan'  => $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year),
            'tahun'  => $q->whereYear('created_at', now()->year),
            default  => $q,
        };
    }

    /** @throws InsufficientStockException */
    public function accept(User $manager, ?CarbonInterface $at = null): void
    {
        $at ??= now();

        DB::transaction(function () use ($manager, $at) {
            $order = static::with('items')->lockForUpdate()->findOrFail($this->id);
            abort_unless($order->status === 'pending', 409, 'Order sudah diproses');

            foreach ($order->items as $item) {
                $this->allocateStock($item);
            }

            $order->update([
                'status'       => 'accepted',
                'order_number' => InvoiceNumber::generate($at),
                'reviewed_by'  => $manager->id,
                'reviewed_at'  => $at,
            ]);

            $this->setRawAttributes($order->getAttributes());
        });
    }

    public function reject(User $manager, ?string $reason = null): void
    {
        abort_unless($this->status === 'pending', 409, 'Order sudah diproses');

        $this->update([
            'status'           => 'rejected',
            'reviewed_by'      => $manager->id,
            'reviewed_at'      => now(),
            'rejection_reason' => $reason,
        ]);
    }

    // FEFO: potong dari batch yang expirednya paling dekat dulu, baris dikunci untuk hindari race condition.
    private function allocateStock(OrderItem $item): void
    {
        $batches = ProductBatch::where('product_id', $item->product_id)
            ->where(fn($q) => $q->whereNull('expiry_date')->orWhere('expiry_date', '>=', today()))
            ->where('quantity', '>', 0)
            ->orderByRaw('expiry_date IS NULL, expiry_date ASC')
            ->lockForUpdate()
            ->get();

        $remaining = $item->quantity;
        foreach ($batches as $batch) {
            if ($remaining <= 0) break;
            $take = min($batch->quantity, $remaining);
            $batch->decrement('quantity', $take);
            $remaining -= $take;
        }

        if ($remaining > 0) {
            throw new InsufficientStockException($item->product_name, $item->quantity - $remaining, $item->quantity);
        }
    }
}
