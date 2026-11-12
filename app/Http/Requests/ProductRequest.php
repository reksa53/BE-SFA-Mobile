<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    // akses dibatasi di route (middleware role:manager)
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'brand'    => Product::canon('brand', $this->input('brand')),
            'category' => Product::canon('category', $this->input('category')),
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product'); // ada saat update, kosong saat store

        $rules = [
            'sku'       => ['required', 'string', 'max:30', Rule::unique('products', 'sku')->ignore($product)],
            'name'      => 'required|string|max:150',
            'brand'     => 'nullable|string|max:100',
            'category'  => 'nullable|string|max:100',
            'unit'      => 'nullable|string|max:20',
            'price'     => 'required|integer|min:0',
            'is_active' => 'boolean', // kirim 1/0 dari multipart
            'photo'     => 'nullable|image|max:2048',
        ];

        // batch awal hanya saat membuat produk
        if (! $product) {
            $rules += [
                'batch.batch_number' => 'required|string|max:50',
                'batch.expiry_date'  => 'nullable|date',
                'batch.quantity'     => 'required|integer|min:1',
                'batch.received_at'  => 'nullable|date',
            ];
        }

        return $rules;
    }
}