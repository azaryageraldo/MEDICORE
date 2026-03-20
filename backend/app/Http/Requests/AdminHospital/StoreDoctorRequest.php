<?php

namespace App\Http\Requests\AdminHospital;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
            'specialization' => ['required', 'string', 'max:255'],
            'sub_specialization' => ['nullable', 'string', 'max:255'],
            'str_number' => ['required', 'string', 'max:255'],
            'sip_number' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string'],
            'poly_assigned' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
            // 'photo' => ['nullable', 'image', 'max:2048'] // we can skip photo upload for now or handle it base64
        ];
    }
}
