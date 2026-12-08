<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimentacoes_estoque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sku_id')->constrained('skus')->restrictOnDelete();
            $table->foreignId('deposito_id')->constrained('depositos')->restrictOnDelete();
            $table->string('tipo', 20)->comment('entrada | venda | cancelamento | devolucao | ajuste');
            $table->integer('quantidade')->comment('Positivo entra, negativo sai');
            $table->integer('saldo_apos')->comment('Quantidade física após a movimentação');
            $table->unsignedInteger('custo_unitario')->nullable()->comment('Centavos');
            $table->nullableMorphs('origem');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('observacao')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['sku_id', 'deposito_id', 'created_at']);
            $table->index('tipo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimentacoes_estoque');
    }
};
