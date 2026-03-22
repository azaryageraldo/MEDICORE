<?php

namespace App\Http\Requests\AdminHospital;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin_rs';
    }

    public function rules(): array
    {
        $staffId = $this->route('staff') ? $this->route('staff')->id : $this->route('id');

        return [
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $staffId,
            'password' => 'nullable|string|min:8',
            'role' => 'sometimes|required|string|in:kasir,admin_rs,farmasi,nurse',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'is_active' => 'boolean',
            'menus' => 'nullable|array',
            'menus.*' => 'string'
        ];
    }
}
