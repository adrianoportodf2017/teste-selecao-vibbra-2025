<?php

namespace Database\Factories;

use App\Models\Bid;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class BidFactory extends Factory
{
    protected $model = Bid::class;

    public function definition(): array
    {
        return [
            'deal_id' => Deal::factory(),
            'user_id' => User::factory(),
            'accepted' => $this->faker->boolean(20),
            'value' => $this->faker->numberBetween(50, 4000),
            'description' => $this->faker->randomElement([
                'Posso retirar amanhã.',
                'Fecho agora!',
                'Tenho interesse se baixar um pouco.',
                'Consigo buscar no fim de semana.',
            ]),
        ];
    }
}
