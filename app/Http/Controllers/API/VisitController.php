<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\VisitController;
use App\Http\Controllers\Controller;
use App\Http\Resources\VisitResource;
use App\Models\User;
use App\Models\Visit;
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

        return (new VisitResource($visit->load('customer')))
            ->response()->setStatusCode(201);
    }

    // PUT /visits/{visit}  (ubah toko / tanggal; hanya yang masih scheduled)
    public function update(Request $request, Visit $visit)
    {
        abort_unless(
            $visit->isScheduled(),
            422,
            'Visit that has been reported cannot be changed.'
        );

        $data = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'visit_date'  => 'required|date_format:Y-m-d',
        ]);

        $visit->update($data);

        return new VisitResource($visit->load('customer'));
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

    // ───────────── Sales ─────────────

    // GET /my-visits
    public function mine(Request $request)
    {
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
