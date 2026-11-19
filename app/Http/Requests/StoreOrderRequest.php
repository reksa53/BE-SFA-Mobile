<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'sales';
    }

    public function rules(): array
    {
        return [
            'customer_id' => [
                'required',
                // pastikan toko ini memang milik sales yang login
                Rule::exists('customers', 'id')->where('assigned_sales_id', $this->user()->id),
            ],
            'notes'              => 'nullable|string',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
        ];
    }
}

