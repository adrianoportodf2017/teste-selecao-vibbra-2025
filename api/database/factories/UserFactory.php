<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class UserFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->name();
        $city = $this->faker->city();
        $state = $this->faker->randomElement(['SP','RJ','MG','DF','PR','RS','BA','PE']);

        return [
            'name' => $name,
            'email' => $this->faker->unique()->safeEmail(),
            'login' => strtolower(str_replace(' ', '.', $name)).$this->faker->numberBetween(1,99),
            'password' => Hash::make('password'), // sobrescrevemos no seeder
            'avatar_url' => null,                  // pode setar no app
            'lat' => $this->faker->latitude(-33, 5),
            'lng' => $this->faker->longitude(-74, -34),
            'address' => $this->faker->streetAddress(),
            'city' => $city,
            'state' => $state,
            'zip_code' => (int) $this->faker->numerify('########'),
        ];
    }
}
