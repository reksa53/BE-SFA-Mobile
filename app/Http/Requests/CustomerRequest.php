<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'manager';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'assigned_sales_id' => ['required', Rule::exists('users', 'id')->where('role', 'sales')],
            'name'       => 'required|string|max:150',
            'owner_name' => 'nullable|string|max:100',
            'phone'      => 'nullable|string|max:20',
            'address'    => 'required|string',
            'notes'      => 'nullable|string',
            'photo'      => 'nullable|image|max:2048',
        ];
    }
}
