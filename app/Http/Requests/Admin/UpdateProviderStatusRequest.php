<?php

namespace App\Http\Requests\Admin;

use App\Models\Provider;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProviderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('notes') && is_string($this->input('notes'))) {
            $trimmed = trim($this->input('notes'));
            $this->merge(['notes' => $trimmed === '' ? null : $trimmed]);
        }
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                'in:' . implode(',', [
                    Provider::STATUS_PENDING,
                    Provider::STATUS_ACTIVE,
                    Provider::STATUS_SUSPENDED,
                    Provider::STATUS_REJECTED,
                ]),
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
                'required_if:status,' . Provider::STATUS_REJECTED . ',' . Provider::STATUS_SUSPENDED,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'notes.required_if' => 'Reason notes are required when suspending or rejecting a provider.',
        ];
    }
}
