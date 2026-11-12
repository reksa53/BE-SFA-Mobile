<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::visibleTo($request->user())
            ->with('sales:id,name')
            ->when($request->search, fn($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(15);

        return CustomerResource::collection($customers);
    }

    public function show(Request $request, int $id)
    {
        // Sales yang buka customer orang lain dapat 404, bukan 403
        $customer = Customer::visibleTo($request->user())->with('sales:id,name')->findOrFail($id);
        return new CustomerResource($customer);
    }

    public function store(CustomerRequest $request)
    {
        $data = $request->safe()->except('photo');
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('customers', 'public');
        }
        $customer = Customer::create($data);
        return (new CustomerResource($customer->load('sales:id,name')))->response()->setStatusCode(201);
    }

    public function update(CustomerRequest $request, Customer $customer)
    {
        $data = $request->safe()->except('photo');
        if ($request->hasFile('photo')) {
            if ($customer->photo_path) Storage::disk('public')->delete($customer->photo_path);
            $data['photo_path'] = $request->file('photo')->store('customers', 'public');
        }
        $customer->update($data);
        return new CustomerResource($customer->load('sales:id,name'));
    }

    public function destroy(Customer $customer)
    {
        $customer->delete(); // soft delete
        return response()->json(['success' => true, 'message' => 'Customer dihapus']);
    }
}
