<?php

namespace Database\Seeders;

use App\Models\Bid;
use App\Models\Deal;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Seeder;

class BidMessageSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $deals = Deal::all();

        if ($users->count() < 2 || $deals->count() === 0) return;

        // Para cada deal, alguns bids/mensagens de usuários diferentes do dono
        foreach ($deals as $deal) {
            $participants = $users->where('id','!=',$deal->user_id)->random(min(3, max(1, $users->count()-1)));

            foreach ($participants as $u) {
                Bid::create([
                    'deal_id' => $deal->id,
                    'user_id' => $u->id,
                    'accepted' => (bool) random_int(0,1),
                    'value' => max(0, (float)$deal->value - random_int(10, 300)),
                    'description' => 'Tenho interesse. '.($deal->type===2 ? 'Posso trocar.' : 'Consigo retirar.'),
                ]);

                Message::create([
                    'deal_id' => $deal->id,
                    'user_id' => $u->id,
                    'title' => 'Dúvida',
                    'message' => 'Ainda está disponível?',
                ]);

                Message::create([
                    'deal_id' => $deal->id,
                    'user_id' => $deal->user_id, // dono responde
                    'title' => 'Resposta',
                    'message' => 'Sim! Posso enviar hoje.',
                ]);
            }
        }
    }
}
