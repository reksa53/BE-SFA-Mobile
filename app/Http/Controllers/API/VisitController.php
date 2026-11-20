<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VisitResource;
use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use App\Services\VisitScheduleGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VisitController extends Controller
{
    // ───────────── Manager ─────────────

    // GET /sales/{sales}/visits?month=2026-11 (month opsional)
    public function indexBySales(Request $request, User $sales)
    {
        abort_unless($sales->role === 'sales', 404);

        $request->validate(['month' => 'nullable|date_format:Y-m']);

        // Buat jadwal mingguan otomatis (bulan yang diminta, atau 3 bulan ke depan).
        $generator = app(VisitScheduleGenerator::class);
        $bulanList = $request->month
            ? [Carbon::createFromFormat('Y-m-d', $request->month . '-01')]
            : [now(), now()->addMonthNoOverflow(), now()->addMonthsNoOverflow(2)];
        foreach ($bulanList as $bulan) {
            $generator->ensureMonth($sales->id, $bulan);
        }

        $visits = Visit::with('customer')
            ->where('sales_id', $sales->id)
            ->when($request->month, function ($q, $month) {
                [$y, $m] = explode('-', $month);
                $q->whereYear('visit_date', $y)->whereMonth('visit_date', $m);
            })
            ->orderBy('visit_date')
            ->orderBy('id')
            ->get();

        return VisitResource::collection($visits);
    }

    // POST /visits
    public function store(Request $request)
    {
        $data = $request->validate([
            'sales_id'    => ['required', Rule::exists('users', 'id')->where('role', 'sales')],
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'visit_date'  => 'required|date_format:Y-m-d',
        ]);

        // Status dikunci di server: jadwal baru selalu scheduled.
        $visit = Visit::create($data + ['status' => Visit::SCHEDULED]);

        return (new VisitResource($visit->load(['customer', 'sales:id,name'])))
            ->response()->setStatusCode(201);
    }

    // PUT /visits/{visit}  (ubah toko / tanggal / sales; hanya yang masih scheduled)
    public function update(Request $request, Visit $visit)
    {
        abort_unless(
            $visit->isScheduled(),
            422,
            'Visit that has been reported cannot be changed.'
        );

        $data = $request->validate([
            // opsional: dipakai saat customer dipindah ke sales lain
            'sales_id'    => ['sometimes', Rule::exists('users', 'id')->where('role', 'sales')],
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'visit_date'  => 'required|date_format:Y-m-d',
        ]);

        $visit->update($data);

        return new VisitResource($visit->load(['customer', 'sales:id,name']));
    }

    // DELETE /visits/{visit}  (hanya yang masih scheduled)
    public function destroy(Visit $visit)
    {
        abort_unless(
            $visit->isScheduled(),
            422,
            'Visit that has been reported cannot be deleted.'
        );

        $visit->delete();

        return response()->noContent();
    }

    // ───────────── Manager & Sales ─────────────

    // GET /customers/{id}/visits
    // Manager: semua customer. Sales: hanya customer miliknya (selain itu 404).
    public function indexByCustomer(Request $request, int $id)
    {
        $customer = Customer::visibleTo($request->user())->findOrFail($id);

        $visits = Visit::with(['sales:id,name', 'customer'])
            ->where('customer_id', $customer->id)
            ->orderBy('visit_date')
            ->orderBy('id')
            ->get();

        return VisitResource::collection($visits);
    }

    // ───────────── Sales ─────────────

    // GET /my-visits
    public function mine(Request $request)
    {
        // Jadwal mingguan otomatis: bulan ini dan 2 bulan ke depan.
        $generator = app(VisitScheduleGenerator::class);
        foreach ([now(), now()->addMonthNoOverflow(), now()->addMonthsNoOverflow(2)] as $bulan) {
            $generator->ensureMonth($request->user()->id, $bulan);
        }

        $visits = Visit::with('customer')
            ->where('sales_id', $request->user()->id)
            ->orderBy('visit_date')
            ->orderBy('id')
            ->get();

        return VisitResource::collection($visits);
    }

    // PATCH /visits/{visit}/report
    public function report(Request $request, Visit $visit)
    {
        // Kunjungan milik sales lain: pura-pura tidak ada.
        abort_unless($visit->sales_id === $request->user()->id, 404);

        abort_unless(
            $visit->isScheduled(),
            422,
            'This visit has already been reported.'
        );

        // Kunjungan masa depan masih terkunci.
        abort_if(
            $visit->visit_date->toDateString() > now()->toDateString(),
            422,
            'This visit is scheduled for a later date.'
        );

        $data = $request->validate([
            'status' => ['required', Rule::in([Visit::VISITED, Visit::NOT_VISITED])],
            'note'   => [
                Rule::requiredIf($request->input('status') === Visit::NOT_VISITED),
                'nullable', 'string', 'max:1000',
            ],
        ]);

        $visit->update([
            'status'      => $data['status'],
            'note'        => $data['note'] ?? null,
            'reported_at' => now(),
        ]);

        return new VisitResource($visit->load('customer'));
    }
}
