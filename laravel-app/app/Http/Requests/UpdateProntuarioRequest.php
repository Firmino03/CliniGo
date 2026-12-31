<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProntuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        // A autorização por dono é feita pela Policy no controller.
        return true;
    }

    public function rules(): array
    {
        // Só as anotações mudam: consulta, paciente e médico são fixos.
        return [
            'anotacoes' => ['required', 'string', 'max:10000'],
        ];
    }
}