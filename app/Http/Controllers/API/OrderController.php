<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\RejectOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = Order::visibleTo($request->user())
            ->with(['customer:id,name', 'sales:id,name', 'items'])
            ->status($request->status)
            ->period($request->period)
            ->when($request->customer_id, fn($q, $id) => $q->where('customer_id', $id)) // BARU
            ->when($request->search, fn($q, $s) => $q->whereHas(
                'customer',
                fn($c) => $c->where('name', 'like', "%{$s}%")
            ))
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 100)); // BARU

        $all = Order::visibleTo($request->user())
            ->period($request->period)
            ->when($request->customer_id, fn($q, $id) => $q->where('customer_id', $id)) // BARU
            ->get();

        return OrderResource::collection($orders)->additional(['summary' => [
            'all'      => $all->count(),
            'pending'  => $all->where('status', 'pending')->count(),
            'accepted' => $all->where('status', 'accepted')->count(),
            'rejected' => $all->where('status', 'rejected')->count(),
        ]]);
    }

    public function show(Request $request, int $id)
    {
        $order = Order::visibleTo($request->user())
            ->with(['customer:id,name', 'sales:id,name', 'items'])
            ->findOrFail($id);

        return new OrderResource($order);
    }

    public function store(StoreOrderRequest $request)
    {
        $order = DB::transaction(function () use ($request) {
            $order = Order::create([
                'customer_id' => $request->validated('customer_id'),
                'sales_id'    => $request->user()->id,
                'notes'       => $request->validated('notes'),
                'status'      => 'pending',
            ]);

            foreach ($request->validated('items') as $row) {
                $product = Product::findOrFail($row['product_id']);
                $order->items()->create([
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'unit_price'   => $product->price,
                    'quantity'     => $row['quantity'],
                ]);
            }

            return $order;
        });

        return (new OrderResource($order->load(['customer:id,name', 'sales:id,name', 'items'])))
            ->response()->setStatusCode(201);
    }

    public function accept(Request $request, Order $order)
    {
        try {
            $order->accept($request->user());
        } catch (InsufficientStockException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return new OrderResource($order->load(['customer:id,name', 'sales:id,name', 'items']));
    }

    public function reject(RejectOrderRequest $request, Order $order)
    {
        $order->reject($request->user(), $request->validated('reason'));

        return new OrderResource($order->load(['customer:id,name', 'sales:id,name', 'items']));
    }

    public function destroy(Request $request, Order $order)
    {
        abort_unless($order->sales_id === $request->user()->id, 403);
        abort_unless($order->status === 'pending', 409, 'Order sudah diproses, tidak bisa dibatalkan');

        $order->delete();

        return response()->json(['success' => true, 'message' => 'Order dibatalkan']);
    }
}
