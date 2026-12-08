<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedores')->restrictOnDelete();
            $table->foreignId('deposito_id')->constrained('depositos')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('data');
            $table->string('numero_nota', 60)->nullable();
            $table->string('status', 20)->default('rascunho')->index()->comment('rascunho | recebida | cancelada');
            $table->unsignedInteger('valor_frete')->default(0)->comment('Centavos; rateado no custo dos itens');
            $table->unsignedInteger('valor_desconto')->default(0)->comment('Centavos');
            $table->unsignedBigInteger('valor_total')->default(0)->comment('Centavos');
            $table->timestamp('recebida_em')->nullable();
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index('data');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compras');
    }
};
