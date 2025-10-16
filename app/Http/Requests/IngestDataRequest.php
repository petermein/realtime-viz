<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IngestDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'metadata' => 'nullable|array',
            'metadata.*' => 'nullable',
        ];
    }

    public function messages(): array
    {
        return [
            'metadata.array' => 'Metadata must be an array.',
        ];
    }
}
