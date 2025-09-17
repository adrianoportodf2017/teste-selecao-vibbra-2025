<?php

namespace Database\Seeders;

use App\Models\Invite;
use App\Models\User;
use Illuminate\Database\Seeder;

class InviteSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        if ($users->count() === 0) return;

        foreach ($users as $u) {
            Invite::create([
                'user_id' => $u->id,
                'user_invited' => null,
                'name' => 'Convidado de '.$u->name,
                'email' => 'conv_'.$u->id.'@example.com',
                'status' => 'sent',
            ]);

            Invite::create([
                'user_id' => $u->id,
                'user_invited' => null,
                'name' => 'Outro Convidado de '.$u->name,
                'email' => 'conv2_'.$u->id.'@example.com',
                'status' => 'accepted',
            ]);
        }
    }
}
