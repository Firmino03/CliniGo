<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMedicoRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $medico = $this->route('medico');

        return [
            'name'             => ['sometimes', 'required', 'string', 'max:255'],
            'email'            => ['sometimes', 'required', 'email', 'max:255',
                                Rule::unique('users', 'email')->ignore($medico->user_id)],
            'password'         => ['sometimes', 'string', 'min:8'],
            'especialidade_id' => ['sometimes', 'required', 'integer', 'exists:especialidades,id'],
            'crm'              => ['sometimes', 'required', 'string', 'max:20',
                                Rule::unique('medicos', 'crm')->ignore($medico)],
        ];
    }
}
