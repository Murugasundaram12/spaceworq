<?php

namespace App\Http\Requests\Provider;

use Illuminate\Foundation\Http\FormRequest;

class StoreProviderStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'min:2', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'mobile' => ['nullable', 'string', 'regex:/^[\d\s\-()+]{7,20}$/', 'max:25'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'provider_role_id' => ['required', 'integer', 'exists:provider_roles,id'],
            'workspace_id' => ['nullable', 'integer', 'exists:workspaces,id'],
        ];
    }
}
