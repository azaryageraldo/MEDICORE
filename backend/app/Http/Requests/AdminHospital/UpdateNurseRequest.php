<?php

namespace App\Http\Requests\AdminHospital;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNurseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin_rs';
    }

    public function rules(): array
    {
        $nurse = $this->route('nurse');
        $nurseId = is_object($nurse) ? $nurse->id : $nurse;

        return [
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|string|email|max:255|unique:users,email,' . $nurseId,
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'str_number' => 'nullable|string|max:50',
            'sip_number' => 'nullable|string|max:50',
            'poly_assigned' => 'nullable|string|max:255',
            'shift' => 'nullable|in:pagi,siang,malam',
            'is_active' => 'boolean',
        ];
    }
}
