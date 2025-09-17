<?php

namespace Database\Seeders;

use App\Models\Deal;
use App\Models\DealPhoto;
use App\Models\User;
use Illuminate\Database\Seeder;

class DealSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        if ($users->count() === 0) return;

        // catálogo inspirado no mock
        $catalog = [
            [1, 2999.90, 'Notebook Samsung Book i7, 16GB, SSD 512GB', null, ['https://blogdomaisvendido.com/wp-content/uploads/2025/03/Notebook-Samsung-Book-Intel-Core-I7-800x544.jpg','https://i.zst.com.br/thumbs/12/24/34/-1162794354.jpg']],
            [1, 119.90,  'Teclado HP K45 USB ABNT2', null, ['https://cdn.awsli.com.br/600x450/2179/2179851/produto/319586494/teclado-hp-k45--3--jbn4kb74xo.jpeg','https://picsum.photos/seed/tecladohp/800/544']],
            [2, 0.0,     'Teclado Tomate TEC-TOM-3 (troca por mouse gamer)', 'Mouse gamer', ['https://cdn.sistemawbuy.com.br/arquivos/a4456ac015133534fb513a1cb95ceb43/produtos/67008d67b40ea/tec-tom-3-6700941d8ca52.jpg','https://picsum.photos/seed/tecladotomate/800/544']],
            [1, 89.90,   'Mouse Logitech G203 RGB, 8000 DPI', null, ['https://picsum.photos/seed/mouse1/800/544','https://picsum.photos/seed/mouse2/800/544']],
            [1, 69.90,   'Mouse sem fio Microsoft 1850', null, ['https://picsum.photos/seed/mousewireless/800/544','https://picsum.photos/seed/mouseoffice/800/544']],
            [3, 2500.00, 'Desejo: Notebook Dell Inspiron 15 (i5, 16GB RAM)', null, ['https://picsum.photos/seed/notebook-dell/800/544','https://picsum.photos/seed/notebook-dell-2/800/544']],
            [1, 799.90,  'Monitor Samsung 24" Full HD 75Hz', null, ['https://picsum.photos/seed/monitor24/800/544','https://picsum.photos/seed/monitor24b/800/544']],
            [1, 249.90,  'Headset HyperX Cloud Stinger', null, ['https://picsum.photos/seed/headset1/800/544','https://picsum.photos/seed/headset2/800/544']],
        ];

        foreach ($catalog as $idx => [$type,$value,$desc,$tradeFor,$photos]) {
            $owner = $users->get($idx % $users->count());
            $deal = Deal::create([
                'user_id' => $owner->id,
                'type' => $type,
                'value' => $value,
                'description' => $desc,
                'trade_for' => $tradeFor,
                'lat' => $owner->lat,
                'lng' => $owner->lng,
                'address' => $owner->address,
                'city' => $owner->city,
                'state' => $owner->state,
                'zip_code' => $owner->zip_code,
                'urgency_type' => 2,
                'urgency_limit_date' => '2025-12-31',
            ]);

            foreach ($photos as $src) {
                DealPhoto::create(['deal_id'=>$deal->id,'src'=>$src]);
            }
        }

        // mais alguns aleatórios
        Deal::factory()
            ->count(12)
            ->create(['user_id' => $users->random()->id])
            ->each(function ($deal) {
                DealPhoto::factory()->create(['deal_id' => $deal->id]);
                DealPhoto::factory()->create(['deal_id' => $deal->id]);
            });
    }
}
