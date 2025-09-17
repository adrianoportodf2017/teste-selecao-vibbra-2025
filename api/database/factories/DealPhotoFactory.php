<?php

namespace Database\Factories;

use App\Models\DealPhoto;
use App\Models\Deal;
use Illuminate\Database\Eloquent\Factories\Factory;

class DealPhotoFactory extends Factory
{
    protected $model = DealPhoto::class;

    public function definition(): array
    {
        return [
            'deal_id' => Deal::factory(),
            'src' => 'https://picsum.photos/seed/'.uniqid().'/800/544',
        ];
    }
}
