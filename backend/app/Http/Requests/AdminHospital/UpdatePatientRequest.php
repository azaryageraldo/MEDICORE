<?php

namespace App\Http\Requests\AdminHospital;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin_rs';
    }

    public function rules(): array
    {
        return [
            'nik' => 'nullable|string|max:16',
            'name' => 'sometimes|required|string|max:255',
            'dob' => 'sometimes|required|date',
            'gender' => 'sometimes|required|in:male,female',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'blood_type' => 'nullable|string|max:5',
            'guarantor' => 'sometimes|required|in:umum,bpjs,asuransi',
            'status' => 'sometimes|required|in:aktif,nonaktif,meninggal',
        ];
    }
}
