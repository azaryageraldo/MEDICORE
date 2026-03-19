<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use App\Models\Hospital;

class UpdateHospitalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $hospitalId = $this->route('hospital');
        $hospital = Hospital::with('admin')->find($hospitalId);
        $adminId = $hospital && $hospital->admin ? $hospital->admin->id : null;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:hospitals,email,' . $hospitalId],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'domain' => ['nullable', 'string', 'max:255'],
            'status' => ['in:active,inactive,suspended'],
            
            // Admin Utama rules
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'string', 'email', 'max:255'],
        ];

        if ($adminId) {
            $rules['admin_email'][] = 'unique:users,email,' . $adminId;
        } else {
            $rules['admin_email'][] = 'unique:users,email';
        }

        if ($this->filled('admin_password')) {
            $rules['admin_password'] = ['string', 'min:8'];
        }

        return $rules;
    }
}
