<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Customer extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Customer $c) {
            do {
                $c->code = 'CUST-' . strtoupper(Str::random(5));
            } while (static::withTrashed()->where('code', $c->code)->exists());
        });
    }

    // Manager lihat semua, Sales hanya miliknya
    public function scopeVisibleTo($q, User $user)
    {
        return $user->role === 'manager' ? $q : $q->where('assigned_sales_id', $user->id);
    }

    public function sales()
    {
        return $this->belongsTo(User::class, 'assigned_sales_id');
    }

    protected $fillable = [
        'assigned_sales_id',
        'visit_day',
        'name',
        'owner_name',
        'phone',
        'address',
        'photo_path',
        'notes',
    ];

    protected $casts = [
        'visit_day' => 'integer',
    ];
}
