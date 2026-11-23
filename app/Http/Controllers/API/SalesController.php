<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SalesResource;
use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SalesController extends Controller
{
    // Untuk daftar sales dan dropdown "Sales yang Menangani" di Add Customer
    public function index(Request $request)
    {
        $sales = User::where('role', 'sales')
            ->where('is_active', true)
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->get();

        return SalesResource::collection($sales);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'phone'    => 'nullable|string|max:20',
            'password' => 'required|string|min:8',
            'photo'    => 'nullable|image|max:2048',
        ]);

        $user = User::create([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'phone'      => $data['phone'] ?? null,
            'password'   => Hash::make($data['password']),
            'role'       => 'sales',   // dikunci di server
            'is_active'  => true,
            'photo_path' => $request->hasFile('photo')
                ? $request->file('photo')->store('sales', 'public')
                : null,
        ]);

        return (new SalesResource($user))->response()->setStatusCode(201);
    }

    // DELETE /sales/{sales}  (khusus manager)
    // Sales tidak dihapus dari database (riwayat kunjungan tetap utuh), tetapi:
    //  - dinonaktifkan dan semua token loginnya dicabut,
    //  - toko miliknya jadi belum ditugaskan,
    //  - jadwal kunjungan yang belum dikerjakan (hari ini dan ke depan) dihapus.
    public function destroy(User $sales)
    {
        abort_unless($sales->role === 'sales', 404);

        DB::transaction(function () use ($sales) {
            Visit::where('sales_id', $sales->id)
                ->where('status', Visit::SCHEDULED)
                ->whereDate('visit_date', '>=', now()->toDateString())
                ->delete();

            // visit_day ikut dikosongkan: hari kunjungan hanya berarti kalau ada sales.
            Customer::where('assigned_sales_id', $sales->id)
                ->update(['assigned_sales_id' => null, 'visit_day' => null]);

            $sales->tokens()->delete();
            $sales->update(['is_active' => false]);
        });

        return response()->noContent();
    }
}
