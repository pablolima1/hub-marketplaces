<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClienteSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrFail();

        Cliente::factory()->count(45)->for($user)->create();
    }
}
