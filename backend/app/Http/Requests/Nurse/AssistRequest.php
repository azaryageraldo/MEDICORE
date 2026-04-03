<?php

namespace App\Http\Requests\Nurse;

use Illuminate\Foundation\Http\FormRequest;

class AssistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === 'nurse';
    }

    public function rules(): array
    {
        return [
            'status' => 'nullable|string|in:pending,scheduled,in_progress,completed,cancelled',
            'subjective' => 'nullable|string',
            'objective' => 'nullable|string',
            'action_taken' => 'nullable|string',
        ];
    }
}
