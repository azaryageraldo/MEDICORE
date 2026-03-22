<?php

namespace App\Http\Requests\AdminHospital;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin_rs';
    }

    public function rules(): array
    {
        return [
            'status' => 'sometimes|required|string|in:unpaid,pending,paid,refunded',
            'payment_method' => 'nullable|string|in:Cash,Transfer,E-Wallet,Asuransi',
            'items' => 'nullable|array',
            'items.*.description' => 'required_with:items|string|max:255',
            'items.*.amount' => 'required_with:items|numeric|min:0',
        ];
    }
}
