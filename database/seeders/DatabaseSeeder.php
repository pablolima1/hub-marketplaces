<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Usuário de desenvolvimento: teste@exemplo.com.br / password
        User::factory()->create([
            'name' => 'Usuário de Teste',
            'email' => 'teste@exemplo.com.br',
        ]);

        $this->call([ClienteSeeder::class, CatalogoSeeder::class]);
    }
}
