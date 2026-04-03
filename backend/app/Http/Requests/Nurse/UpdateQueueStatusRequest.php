<?php

namespace App\Http\Requests\Nurse;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQueueStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'nurse';
    }

    public function rules(): array
    {
        return [
            'status' => 'required|in:pending,scheduled,in_progress,completed,cancelled',
        ];
    }
}
