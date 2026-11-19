<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role:manager di route
    }

    public function rules(): array
    {
        return [
            // Boleh kosong, tapi wajib kalau hari kunjungan diisi.
            'assigned_sales_id' => [
                'nullable',
                'required_with:visit_day',
                Rule::exists('users', 'id')->where('role', 'sales'),
            ],
            // 1 = Senin ... 5 = Jumat
            'visit_day'  => 'nullable|integer|between:1,5',
            'name'       => 'required|string|max:150',
            'owner_name' => 'nullable|string|max:100',
            'phone'      => 'nullable|string|max:20',
            'address'    => 'required|string',
            'notes'      => 'nullable|string',
            'photo'      => 'nullable|image|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'assigned_sales_id.required_with' => 'Pilih sales kalau hari kunjungan diisi.',
            'visit_day.between'              => 'Hari kunjungan harus Senin (1) sampai Jumat (5).',
        ];
    }
}
