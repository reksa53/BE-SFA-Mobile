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
use App\Http\Requests\UpdateOrderRequest;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $base = Order::visibleTo($request->user())
            ->period($request->period)
            ->when($request->customer_id, fn ($q, $id) => $q->where('customer_id', $id));

        $orders = (clone $base)
            ->with(['customer:id,name', 'sales:id,name', 'items'])
            ->status($request->status)
            ->when($request->search, fn ($q, $s) => $q->whereHas('customer', fn ($c) => $c->where('name', 'like', "%{$s}%")))
            ->latest()
            ->paginate(min($request->integer('per_page', 15), 100));

        $counts = $base->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return OrderResource::collection($orders)->additional(['summary' => [
            'all'      => $counts->sum(),
            'pending'  => $counts->get('pending', 0),
            'accepted' => $counts->get('accepted', 0),
            'rejected' => $counts->get('rejected', 0),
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

        public function update(UpdateOrderRequest $request, Order $order)
    {
        abort_unless($order->sales_id === $request->user()->id, 403);

        DB::transaction(function () use ($request, $order) {
            // accept() juga mengunci baris ini, jadi edit dan accept tidak bisa jalan bersamaan
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            abort_unless($locked->status === 'pending', 409, 'Order sudah diproses, tidak bisa diubah');

            $rows     = collect($request->validated('items'))->keyBy('product_id');
            $existing = $locked->items()->get()->keyBy('product_id');

            $locked->items()->whereNotIn('product_id', $rows->keys()->all())->delete();

            foreach ($rows as $productId => $row) {
                if ($item = $existing->get($productId)) {
                    $item->update(['quantity' => $row['quantity']]); // harga lama tetap
                    continue;
                }
                $product = Product::findOrFail($productId);
                $locked->items()->create([
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'unit_price'   => $product->price,
                    'quantity'     => $row['quantity'],
                ]);
            }

            $locked->touch();
        });

        return new OrderResource($order->refresh()->load(['customer:id,name', 'sales:id,name', 'items']));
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
