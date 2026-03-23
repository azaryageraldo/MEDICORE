<?php

namespace App\Http\Requests\Doctor;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicalOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'patient_id' => 'required|exists:patients,id',
            'medical_record_id' => 'nullable|exists:medical_records,id',
            'type' => 'required|in:lab,radiology',
            'priority' => 'required|in:normal,cito',
            'clinical_diagnosis' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.test_name' => 'required|string|max:255',
            'items.*.notes' => 'nullable|string',
        ];
    }
}
