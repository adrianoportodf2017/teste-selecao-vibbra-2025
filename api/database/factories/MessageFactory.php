<?php

namespace Database\Factories;

use App\Models\Message;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        return [
            'deal_id' => Deal::factory(),
            'user_id' => User::factory(),
            'title' => $this->faker->randomElement(['Dúvida','Resposta','Pergunta']),
            'message' => $this->faker->randomElement([
                'Ainda está na garantia?',
                'Sim, até 12/2025.',
                'Aceita troca?',
                'Pode mandar mais fotos?',
            ]),
        ];
    }
}
