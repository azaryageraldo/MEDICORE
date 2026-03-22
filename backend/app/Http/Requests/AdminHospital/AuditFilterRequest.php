<?php

namespace App\Http\Requests\AdminHospital;

use Illuminate\Foundation\Http\FormRequest;

class AuditFilterRequest extends FormRequest
{
    public function authorize()
    {
        return auth()->check() && (auth()->user()->role === 'admin_rs' || auth()->user()->role === 'super_admin');
    }

    public function rules()
    {
        return [
            'type' => 'required|string|in:activity,login,audit',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ];
    }
}
