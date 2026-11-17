<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visit extends Model
{
    public const SCHEDULED = 'scheduled';
    public const VISITED = 'visited';
    public const NOT_VISITED = 'not_visited';

    protected $fillable = [
        'sales_id', 'customer_id', 'visit_date', 'status', 'note', 'reported_at',
    ];

    protected $casts = [
        'visit_date'  => 'date:Y-m-d',
        'reported_at' => 'datetime',
    ];

    public function sales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_id');
    }

    // withTrashed: customer yang sudah dihapus tetap tampil di riwayat kunjungan.
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function isScheduled(): bool
    {
        return $this->status === self::SCHEDULED;
    }
}
