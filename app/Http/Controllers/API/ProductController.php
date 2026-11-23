<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\Cloudinary;

class ProductController extends Controller
{
    private const NEAR_EXPIRED_DAYS = 730; // tebakan, tanya tim

    public function index(Request $request)
    {
        $limit = today()->addDays(self::NEAR_EXPIRED_DAYS)->toDateString();

        $products = Product::withStock()
            ->where('is_active', $request->status !== 'inactive')
            ->when($request->search, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$s}%")
                ->orWhere('sku', 'like', "%{$s}%")))
            ->when($request->brand, fn ($q, $b) => $q->whereIn('brand', explode(',', $b)))
            ->when($request->category, fn ($q, $c) => $q->whereIn('category', explode(',', $c)))
            ->when($request->status, fn ($q, $s) => match ($s) {
                'available'    => $q->having('stock', '>', 0),
                'out_of_stock' => $q->havingRaw('COALESCE(stock, 0) = 0'),
                'near_expired' => $q->having('nearest_expiry', '<', $limit),
                default        => $q,
            })
            ->orderBy('name')
            ->paginate(15);

        // ringkasan semua produk aktif, tidak ikut filter (sesuai desain)
        // shortcut: dihitung di PHP, cukup untuk ratusan produk; ganti query agregat bila ribuan
        $all = Product::withStock()->where('is_active', true)->get();

        return ProductResource::collection($products)->additional(['summary' => [
            'total'        => $all->count(),
            'available'    => $all->where('stock', '>', 0)->count(),
            'out_of_stock' => $all->filter(fn ($p) => ! $p->stock)->count(),
            'near_expired' => $all->filter(fn ($p) => $p->nearest_expiry && $p->nearest_expiry < $limit)->count(),
        ]]);
    }

    // pilihan filter diambil dari data; kategori menyempit sesuai brand
    public function filters(Request $request)
    {
        $base = Product::where('is_active', true);

        return response()->json(['data' => [
            'brands' => (clone $base)->whereNotNull('brand')->distinct()->orderBy('brand')->pluck('brand'),
            'categories' => (clone $base)
                ->when($request->brand, fn ($q, $b) => $q->whereIn('brand', explode(',', $b)))
                ->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]]);
    }

    public function show(int $id)
    {
        return new ProductResource($this->find($id));
    }

    public function store(ProductRequest $request)
    {
        // produk + batch awal harus sama-sama tersimpan atau tidak sama sekali
        $product = DB::transaction(function () use ($request) {
            $data = $request->safe()->except(['photo', 'batch']);
            if ($request->hasFile('photo')) {
                $new = Cloudinary::upload($request->file('photo'), 'products');
                if ($product->photo_path) Cloudinary::delete($product->photo_path); // foto lama dibuang setelah yang baru berhasil
                $data['photo_path'] = $new;
            }
                $data['photo_path'] = Cloudinary::upload($request->file('photo'), 'products');
            $product = Product::create($data);
            $this->addBatchTo($product, $request->validated('batch'));

            return $product;
        });

        return (new ProductResource($this->find($product->id)))->response()->setStatusCode(201);
    }

    public function update(ProductRequest $request, Product $product)
    {
        $data = $request->safe()->except('photo');
        if ($request->hasFile('photo')) {
            $new = Cloudinary::upload($request->file('photo'), 'products');
            if ($product->photo_path) Cloudinary::delete($product->photo_path); // foto lama dibuang setelah yang baru berhasil
            $data['photo_path'] = $new;
        }
            if ($product->photo_path) Storage::disk('public')->delete($product->photo_path);
            $data['photo_path'] = Cloudinary::upload($request->file('photo'), 'products');
        $product->update($data);

        return new ProductResource($this->find($product->id));
    }

    public function destroy(Product $product)
    {
        $product->delete(); // soft delete

        return response()->json(['success' => true, 'message' => 'Produk dihapus']);
    }

    public function addBatch(Request $request, Product $product)
    {
        $data = $request->validate([
            'batch_number' => ['required', 'string', 'max:50',
                Rule::unique('product_batches', 'batch_number')->where('product_id', $product->id)],
            'expiry_date'  => 'nullable|date',
            'quantity'     => 'required|integer|min:1',
            'received_at'  => 'nullable|date',
        ]);
        $this->addBatchTo($product, $data);

        return (new ProductResource($this->find($product->id)))->response()->setStatusCode(201);
    }

    private function addBatchTo(Product $product, array $b): void
    {
        $product->batches()->create([
            'batch_number'     => $b['batch_number'],
            'expiry_date'      => $b['expiry_date'] ?? null,
            'initial_quantity' => $b['quantity'],
            'quantity'         => $b['quantity'],
            'received_at'      => $b['received_at'] ?? today(),
        ]);
    }

    private function find(int $id): Product
    {
        return Product::withStock()
            ->with(['batches' => fn ($q) => $q->orderByRaw('expiry_date IS NULL, expiry_date ASC')]) // FEFO
            ->findOrFail($id);
    }
}