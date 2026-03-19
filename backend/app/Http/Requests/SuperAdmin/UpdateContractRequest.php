<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateContractRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Assuming super admin is authorized
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hospital_id' => 'sometimes|required|exists:hospitals,id',
            'service_type' => 'sometimes|required|string|max:255',
            'duration_months' => 'sometimes|required|integer|min:1',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'sometimes|required|date|after_or_equal:start_date',
            'document' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
            'notes' => 'nullable|string',
            'status' => 'sometimes|string|in:active,expired,pending',
        ];
    }
}
