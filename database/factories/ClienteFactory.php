<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClienteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nombre' => $this->faker->company(),
            'documento' => strtoupper($this->faker->bothify('B-########')),
            'email' => $this->faker->unique()->companyEmail(),
            'telefono' => $this->faker->phoneNumber(),
            'direccion' => $this->faker->streetAddress(),
            'ciudad' => $this->faker->city(),
        ];
    }
}
