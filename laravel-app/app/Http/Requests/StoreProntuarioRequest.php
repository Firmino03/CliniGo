<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProntuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Recepção não escreve prontuário. A regra "dono da consulta" fica na Policy.
        return in_array($this->user()?->role, ['admin', 'medico']);
    }

    public function rules(): array
    {
        return [
            'consulta_id' => [
                'required',
                'integer',
                Rule::exists('consultas', 'id')->where('status', 'realizada'),
                Rule::unique('prontuarios', 'consulta_id'),
            ],
            'anotacoes' => ['required', 'string', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'consulta_id.exists' => 'A consulta precisa existir e estar com status "realizada".',
            'consulta_id.unique' => 'Esta consulta já possui um prontuário.',
        ];
    }
}