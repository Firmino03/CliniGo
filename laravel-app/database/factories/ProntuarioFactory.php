<?php

namespace Database\Factories;

use App\Models\Consulta;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProntuarioFactory extends Factory
{
    public function definition(): array
    {
        return [
            'consulta_id' => Consulta::factory()->realizada(),
            'paciente_id' => fn (array $attrs) => Consulta::find($attrs['consulta_id'])->paciente_id,
            'medico_id' => fn (array $attrs) => Consulta::find($attrs['consulta_id'])->medico_id,
            'anotacoes' => fake()->paragraph(),
        ];
    }
}