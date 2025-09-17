<?php

namespace Database\Factories;

use App\Models\Deal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DealFactory extends Factory
{
    protected $model = Deal::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement([1,2,3]); // 1 venda, 2 troca, 3 desejo
        $citySet = collect([
            ['Brasilia','DF', -15.793889, -47.882778],
            ['Sao Paulo','SP', -23.550520, -46.633308],
            ['Rio de Janeiro','RJ', -22.906847, -43.172897],
            ['Belo Horizonte','MG', -19.916681, -43.934493],
            ['Curitiba','PR', -25.428356, -49.273251],
            ['Porto Alegre','RS', -30.034647, -51.217659],
            ['Salvador','BA', -12.973040, -38.502304],
            ['Recife','PE', -8.052240, -34.928612],
        ])->random();

        return [
            'user_id' => User::factory(),
            'type' => $type,
            'value' => $type === 3 ? 0 : $this->faker->numberBetween(50, 4500),
            'description' => $this->faker->randomElement([
                'Notebook Samsung Book i7, 16GB, SSD 512GB',
                'Teclado HP K45 USB ABNT2',
                'Teclado Tomate TEC-TOM-3 (troca por mouse gamer)',
                'Mouse Logitech G203 RGB, 8000 DPI',
                'Mouse sem fio Microsoft 1850',
                'Desejo: Notebook Dell Inspiron 15 (i5, 16GB RAM)',
                'Monitor Samsung 24" Full HD 75Hz',
                'Headset HyperX Cloud Stinger',
            ]),
            'trade_for' => $type === 2 ? $this->faker->randomElement(['Mouse gamer','Notebook gamer','Monitor 27"','Teclado mecânico']) : null,
            'lat' => $citySet[2],
            'lng' => $citySet[3],
            'address' => $this->faker->streetAddress(),
            'city' => $citySet[0],
            'state' => $citySet[1],
            'zip_code' => (int) $this->faker->numerify('########'),
            'urgency_type' => $this->faker->randomElement([1,2,3,4]),
            'urgency_limit_date' => $this->faker->optional(0.3)->dateTimeBetween('+1 week', '+6 months'),
        ];
    }
}
