<?php

namespace App\Http\Requests\Admin;

use App\Models\Provider;
use App\Models\ProviderDocument;
use Illuminate\Foundation\Http\FormRequest;

class VerifyProviderKycRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('kyc_notes') && is_string($this->input('kyc_notes'))) {
            $trimmed = trim($this->input('kyc_notes'));
            $this->merge(['kyc_notes' => $trimmed === '' ? null : $trimmed]);
        }
    }

    public function rules(): array
    {
        return [
            'kyc_status' => [
                'required',
                'string',
                'in:' . implode(',', [
                    Provider::KYC_PENDING,
                    Provider::KYC_VERIFIED,
                    Provider::KYC_REJECTED,
                ]),
            ],
            'kyc_notes' => [
                'nullable',
                'string',
                'max:1000',
                'required_if:kyc_status,' . Provider::KYC_REJECTED,
            ],
            'document_decisions' => ['nullable', 'array'],
            'document_decisions.*.id' => ['required', 'integer', 'exists:provider_documents,id'],
            'document_decisions.*.status' => ['required', 'string', 'in:' . ProviderDocument::STATUS_APPROVED . ',' . ProviderDocument::STATUS_REJECTED],
            'document_decisions.*.review_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'kyc_notes.required_if' => 'KYC rejection notes are required when rejecting provider KYC.',
        ];
    }
}
