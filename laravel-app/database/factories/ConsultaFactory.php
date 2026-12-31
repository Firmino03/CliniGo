<?php

namespace Database\Factories;

use App\Models\Medico;
use App\Models\Paciente;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConsultaFactory extends Factory
{
    public function definition(): array
    {
        $inicio = Carbon::instance(fake()->dateTimeBetween('-30 days', '+30 days'))->startOfMinute();

        return [
            'paciente_id' => Paciente::factory(),
            'medico_id' => Medico::factory(),
            'inicio' => $inicio,
            'fim' => $inicio->copy()->addMinutes(30),
            'status' => 'agendada',
        ];
    }

    public function realizada(): static
    {
        return $this->state(fn () => ['status' => 'realizada']);
    }
}