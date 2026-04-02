<?php

namespace App\Http\Requests\AdminHospital;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDoctorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $doctor = $this->route('doctor');
        $doctorId = is_object($doctor) ? $doctor->id : $doctor;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($doctorId)],
            'password' => ['nullable', 'string', 'min:8'],
            'specialization' => ['required', 'string', 'max:255'],
            'sub_specialization' => ['nullable', 'string', 'max:255'],
            'str_number' => ['required', 'string', 'max:255'],
            'sip_number' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string'],
            'poly_assigned' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }
}
