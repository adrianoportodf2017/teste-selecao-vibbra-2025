<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 8 usuários com senha "1" ... "8"
        for ($i=1; $i<=8; $i++) {
            User::updateOrCreate(
                ['email' => "user{$i}@example.com"],
                [
                    'name' => "User {$i}",
                    'login' => "user{$i}",
                    'password' => Hash::make((string)$i),
                    'avatar_url' => null,
                    'lat' => -15.793889 + ($i*0.01),
                    'lng' => -47.882778 + ($i*0.01),
                    'address' => "SCS Quadra {$i}",
                    'city' => 'Brasilia',
                    'state' => 'DF',
                    'zip_code' => 70000000 + $i,
                ]
            );
        }
    }
}
