<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    /** Batch dianggap "hampir kedaluwarsa" kalau expired dalam N hari. */
    private const NEAR_EXPIRY_DAYS = 30;

    /** Customer dianggap perlu follow-up kalau tidak order dalam N hari. */
    private const INACTIVE_DAYS = 30;

    // GET /dashboard  (isi berbeda per role; periode = bulan berjalan)
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $from = now()->startOfMonth();
        $to   = now()->endOfMonth();

        $payload = match ($user->role) {
            'manager' => $this->manager($user, $from, $to),
            'sales'   => $this->sales($user, $from, $to),
            default   => abort(403, 'Role tidak dikenali'),
        };

        return response()->json(['data' => [
            'role'   => $user->role,
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
        ] + $payload]);
    }

    // ───────────── Manager: gambaran keseluruhan ─────────────

    private function manager(User $user, Carbon $from, Carbon $to): array
    {
        $today = today()->toDateString();

        $visits = Visit::whereBetween('visit_date', [$from->toDateString(), $to->toDateString()])
            ->get(['id', 'sales_id', 'status', 'visit_date']);

        $salesNames = User::where('role', 'sales')->pluck('name', 'id');

        // Sales dengan kunjungan terlewat terbanyak bulan ini.
        $behind = $visits
            ->filter(fn ($v) => $v->status === Visit::SCHEDULED && $v->visit_date->toDateString() < $today)
            ->groupBy('sales_id')
            ->map->count()
            ->sortDesc()
            ->take(5)
            ->map(fn ($count, $salesId) => [
                'id'      => (int) $salesId,
                'name'    => $salesNames[$salesId] ?? '-',
                'overdue' => $count,
            ])
            ->values();

        $pendingList = Order::with(['customer:id,name', 'sales:id,name', 'items'])
            ->where('status', 'pending')
            ->oldest()
            ->limit(5)
            ->get()
            ->map(fn (Order $o) => [
                'id'         => $o->id,
                'customer'   => $o->customer?->name ?? '-',
                'sales'      => $o->sales?->name ?? '-',
                'total'      => (int) $o->total,
                'created_at' => $o->created_at?->toIso8601String(),
            ])
            ->values();

        // Produk aktif yang tidak punya batch valid (qty > 0 dan belum expired).
        $hasValidBatch = fn ($q) => $q->select(DB::raw(1))
            ->from('product_batches')
            ->whereColumn('product_batches.product_id', 'products.id')
            ->where('product_batches.quantity', '>', 0)
            ->where(fn ($w) => $w->whereNull('product_batches.expiry_date')
                ->orWhere('product_batches.expiry_date', '>=', today()));

        $outOfStock = Product::query()
            ->when(Schema::hasColumn('products', 'is_active'), fn ($q) => $q->where('is_active', true))
            ->whereNotExists($hasValidBatch)
            ->count();

        $nearExpired = ProductBatch::where('quantity', '>', 0)
            ->whereBetween('expiry_date', [today(), today()->addDays(self::NEAR_EXPIRY_DAYS)])
            ->count();

        return [
            'orders' => $this->orderStats($user) + [
                'pending_total' => Order::where('status', 'pending')->count(),
                'pending_list'  => $pendingList,
            ],
            // Grafik: omzet 6 bulan terakhir dan peringkat sales bulan ini.
            'revenue_trend'     => $this->revenueTrend(),
            'sales_performance' => $this->salesPerformance(),
            'visits' => [
                'today'        => $this->visitStats(
                    $visits->filter(fn ($v) => $v->visit_date->toDateString() === $today),
                    $today
                ),
                'month'        => $this->visitStats($visits, $today),
                'behind_sales' => $behind,
            ],
            'customers' => [
                'total'      => Customer::count(),
                'unassigned' => Customer::whereNull('assigned_sales_id')->count(),
            ],
            'sales_total' => User::where('role', 'sales')->where('is_active', true)->count(),
            'stock' => [
                'out_of_stock'         => $outOfStock,
                'near_expired_batches' => $nearExpired,
                'near_expiry_days'     => self::NEAR_EXPIRY_DAYS,
            ],
        ];
    }

    // ───────────── Sales: khusus customer yang ditugaskan ke dia ─────────────

    private function sales(User $user, Carbon $from, Carbon $to): array
    {
        $today = today()->toDateString();

        $visits = Visit::with('customer:id,name,address')
            ->where('sales_id', $user->id)
            ->whereBetween('visit_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('visit_date')
            ->orderBy('id')
            ->get();

        $todayVisits = $visits
            ->filter(fn ($v) => $v->visit_date->toDateString() === $today)
            ->values();

        // Order terakhir (pending/accepted) per customer, hanya milik sales ini.
        $lastOrder = Order::visibleTo($user)
            ->whereIn('status', ['pending', 'accepted'])
            ->selectRaw('customer_id, MAX(created_at) as last_order_at')
            ->groupBy('customer_id')
            ->pluck('last_order_at', 'customer_id');

        $threshold = now()->subDays(self::INACTIVE_DAYS);

        $inactive = Customer::visibleTo($user)
            ->get(['id', 'name', 'address'])
            ->map(function (Customer $c) use ($lastOrder) {
                $last = $lastOrder[$c->id] ?? null;

                return [
                    'id'      => $c->id,
                    'name'    => $c->name,
                    'address' => $c->address,
                    'last'    => $last ? Carbon::parse($last) : null,
                ];
            })
            ->filter(fn ($c) => $c['last'] === null || $c['last']->lt($threshold))
            // Yang belum pernah order di depan, lalu yang paling lama tidak order.
            ->sortBy(fn ($c) => $c['last']?->timestamp ?? 0)
            ->take(5)
            ->map(fn ($c) => [
                'id'            => $c['id'],
                'name'          => $c['name'],
                'address'       => $c['address'],
                'last_order_at' => $c['last']?->toIso8601String(),
                'days_since'    => $c['last'] ? abs((int) $c['last']->diffInDays(now())) : null,
            ])
            ->values();

        return [
            'customers' => ['total' => Customer::visibleTo($user)->count()],
            'visits' => [
                'today' => $this->visitStats($todayVisits, $today),
                'month' => $this->visitStats($visits, $today),
            ],
            'today_visits' => $todayVisits->map(fn ($v) => [
                'id'       => $v->id,
                'status'   => $v->status,
                'customer' => [
                    'id'      => $v->customer?->id,
                    'name'    => $v->customer?->name ?? '-',
                    'address' => $v->customer?->address,
                ],
            ])->values(),
            'orders'             => $this->orderStats($user),
            // Grafik & peringkat khusus sales ini.
            'revenue_trend'      => $this->revenueTrend(6, $user->id),
            'customer_sales'     => $this->customerSales($user),
            'ranking'            => $this->ranking($user),
            'inactive_customers' => $inactive,
            'inactive_days'      => self::INACTIVE_DAYS,
        ];
    }

    // ───────────── Grafik ─────────────

    /** Omzet order accepted per bulan, N bulan terakhir (termasuk bulan ini), terlama dulu. */
    private function revenueTrend(int $months = 6, ?int $salesId = null): array
    {
        $points = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);

            $row = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereNull('orders.deleted_at')
                ->where('orders.status', 'accepted')
                ->whereMonth('orders.created_at', $month->month)
                ->whereYear('orders.created_at', $month->year)
                ->when($salesId, fn ($q) => $q->where('orders.sales_id', $salesId))
                ->selectRaw('COALESCE(SUM(order_items.unit_price * order_items.quantity), 0) as revenue, COUNT(DISTINCT orders.id) as orders')
                ->first();

            $points[] = [
                'month'   => $month->format('Y-m'),
                'revenue' => (int) $row->revenue,
                'orders'  => (int) $row->orders,
            ];
        }

        return $points;
    }

    /** Peringkat sales bulan ini: omzet, jumlah barang, dan jumlah order accepted. */
    private function salesPerformance(int $limit = 10): array
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('users', 'users.id', '=', 'orders.sales_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.status', 'accepted')
            ->whereMonth('orders.created_at', now()->month)
            ->whereYear('orders.created_at', now()->year)
            ->groupBy('users.id', 'users.name')
            ->selectRaw('users.id as id, users.name as name, SUM(order_items.unit_price * order_items.quantity) as revenue, SUM(order_items.quantity) as quantity, COUNT(DISTINCT orders.id) as orders')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => [
                'id'       => (int) $r->id,
                'name'     => $r->name,
                'revenue'  => (int) $r->revenue,
                'quantity' => (int) $r->quantity,
                'orders'   => (int) $r->orders,
            ])
            ->values()
            ->all();
    }

    // ───────────── Khusus sales ─────────────

    /** Customer dengan penjualan terbesar bulan ini, hanya dari order milik sales ini. */
    private function customerSales(User $user, int $limit = 5): array
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.status', 'accepted')
            ->where('orders.sales_id', $user->id)
            ->whereMonth('orders.created_at', now()->month)
            ->whereYear('orders.created_at', now()->year)
            ->groupBy('customers.id', 'customers.name')
            ->selectRaw('customers.id as id, customers.name as name, SUM(order_items.unit_price * order_items.quantity) as revenue, SUM(order_items.quantity) as quantity, COUNT(DISTINCT orders.id) as orders')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => [
                'id'       => (int) $r->id,
                'name'     => $r->name,
                'revenue'  => (int) $r->revenue,
                'quantity' => (int) $r->quantity,
                'orders'   => (int) $r->orders,
            ])
            ->values()
            ->all();
    }

    /**
     * Posisi sales ini di antara semua sales aktif bulan ini.
     * Skor = 60% omzet + 40% kunjungan selesai, masing-masing dibanding yang
     * tertinggi. Hanya posisi sales ini yang dikirim, bukan data sales lain.
     */
    private function ranking(User $user): array
    {
        $from = now()->startOfMonth()->toDateString();
        $to   = now()->endOfMonth()->toDateString();

        $salesIds = User::where('role', 'sales')->where('is_active', true)->pluck('id');
        if (! $salesIds->contains($user->id)) {
            $salesIds->push($user->id);
        }

        $revenue = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.status', 'accepted')
            ->whereMonth('orders.created_at', now()->month)
            ->whereYear('orders.created_at', now()->year)
            ->groupBy('orders.sales_id')
            ->selectRaw('orders.sales_id as sales_id, SUM(order_items.unit_price * order_items.quantity) as revenue')
            ->pluck('revenue', 'sales_id');

        $visits = Visit::whereBetween('visit_date', [$from, $to])
            ->where('status', Visit::VISITED)
            ->selectRaw('sales_id, COUNT(*) as c')
            ->groupBy('sales_id')
            ->pluck('c', 'sales_id');

        $rows = $salesIds->map(fn ($id) => [
            'id'      => $id,
            'revenue' => (int) ($revenue[$id] ?? 0),
            'visits'  => (int) ($visits[$id] ?? 0),
        ]);

        $maxRevenue = (int) $rows->max('revenue');
        $maxVisits  = (int) $rows->max('visits');

        $scored = $rows->map(fn ($r) => $r + [
            'score' => round(
                ($maxRevenue > 0 ? $r['revenue'] / $maxRevenue : 0) * 60
                + ($maxVisits > 0 ? $r['visits'] / $maxVisits : 0) * 40,
                1
            ),
        ]);

        $mine = $scored->firstWhere('id', $user->id);
        $rank = fn (string $key) => 1 + $scored->filter(fn ($r) => $r[$key] > $mine[$key])->count();

        return [
            'total'        => $scored->count(),
            'score'        => $mine['score'],
            'active'       => $mine['revenue'] > 0 || $mine['visits'] > 0,
            'overall_rank' => $rank('score'),
            'revenue'      => ['rank' => $rank('revenue'), 'value' => $mine['revenue'], 'top' => $maxRevenue],
            'visits'       => ['rank' => $rank('visits'), 'value' => $mine['visits'], 'top' => $maxVisits],
            'weights'      => ['revenue' => 60, 'visits' => 40],
        ];
    }

    // ───────────── Helper ─────────────

    /** Order bulan ini (dibuat bulan ini) + omzet dari yang accepted. */
    private function orderStats(User $user): array
    {
        $byStatus = Order::visibleTo($user)
            ->period('bulan')
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $revenue = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at')
            ->where('orders.status', 'accepted')
            ->whereMonth('orders.created_at', now()->month)
            ->whereYear('orders.created_at', now()->year)
            ->when($user->role === 'sales', fn ($q) => $q->where('orders.sales_id', $user->id))
            ->sum(DB::raw('order_items.unit_price * order_items.quantity'));

        $pending  = (int) ($byStatus['pending'] ?? 0);
        $accepted = (int) ($byStatus['accepted'] ?? 0);
        $rejected = (int) ($byStatus['rejected'] ?? 0);

        return [
            'all'      => $pending + $accepted + $rejected,
            'pending'  => $pending,
            'accepted' => $accepted,
            'rejected' => $rejected,
            'revenue'  => (int) $revenue,
        ];
    }

    /** pending = terjadwal hari ini/ke depan; overdue = terjadwal tapi tanggalnya lewat. */
    private function visitStats(Collection $visits, string $today): array
    {
        $upcoming = fn ($v) => $v->visit_date->toDateString() >= $today;

        return [
            'total'   => $visits->count(),
            'done'    => $visits->where('status', Visit::VISITED)->count(),
            'missed'  => $visits->where('status', Visit::NOT_VISITED)->count(),
            'pending' => $visits->filter(fn ($v) => $v->status === Visit::SCHEDULED && $upcoming($v))->count(),
            'overdue' => $visits->filter(fn ($v) => $v->status === Visit::SCHEDULED && ! $upcoming($v))->count(),
        ];
    }
}