<?php

namespace App\Http\Requests\AdminHospital;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'admin_rs';
    }

    public function rules(): array
    {
        return [
            'patient_id' => 'sometimes|required|exists:patients,id',
            'doctor_id' => 'sometimes|required|exists:users,id',
            'doctor_schedule_id' => 'nullable|exists:doctor_schedules,id',
            'appointment_date' => 'sometimes|required|date',
            'poly_assigned' => 'nullable|string|max:255',
            'status' => 'sometimes|required|string|in:scheduled,confirmed,completed,cancelled,no_show',
            'complaint' => 'nullable|string|max:1000',
        ];
    }
}
