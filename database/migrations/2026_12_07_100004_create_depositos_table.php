<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depositos', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('tipo', 20)->default('proprio')->comment('proprio | fulfillment');
            $table->boolean('padrao')->default(false)->comment('Depósito usado nas vendas e compras');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        // O sistema sempre precisa de um depósito; em produção ele já nasce com a migration.
        DB::table('depositos')->insert([
            'nome' => 'Próprio',
            'tipo' => 'proprio',
            'padrao' => true,
            'ativo' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('depositos');
    }
};
