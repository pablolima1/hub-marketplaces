<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estoques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sku_id')->constrained('skus')->cascadeOnDelete();
            $table->foreignId('deposito_id')->constrained('depositos')->restrictOnDelete();
            $table->integer('quantidade_fisica')->default(0)->comment('Pode ficar negativo em caso de venda acima do saldo');
            $table->unsignedInteger('quantidade_reservada')->default(0)->comment('Pedidos ainda não baixados');
            $table->timestamps();

            $table->unique(['sku_id', 'deposito_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estoques');
    }
};
