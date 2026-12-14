<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

class FacturaFactory extends Factory
{
    public function definition(): array
    {
        $fecha = $this->faker->dateTimeBetween('-6 months', 'now');

        return [
            'numero' => 'F-'.$fecha->format('Y').'-'.$this->faker->unique()->numerify('9###'),
            'cliente_id' => Cliente::factory(),
            'fecha' => $fecha,
            'vencimiento' => (clone $fecha)->modify('+30 days'),
            'estado' => 'pendiente',
            'impuesto_porcentaje' => 21,
        ];
    }
}
