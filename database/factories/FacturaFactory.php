<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FacturaFactory extends Factory
{
    public function definition(): array
    {
        $fecha = $this->faker->dateTimeBetween('-6 months', 'now');

        return [
            'numero' => 'F-'.$fecha->format('Y').'-'.$this->faker->unique()->numerify('9###'),
            'user_id' => User::factory(),
            'cliente_id' => fn (array $a) => Cliente::factory()->create(['user_id' => $a['user_id']])->id,
            'fecha' => $fecha,
            'vencimiento' => (clone $fecha)->modify('+30 days'),
            'estado' => 'pendiente',
        ];
    }
}
