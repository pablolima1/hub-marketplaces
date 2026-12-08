<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('produto_id')->constrained('produtos')->cascadeOnDelete();
            $table->string('codigo', 60)->unique()->comment('SKU usado nos marketplaces');
            $table->string('nome_variacao')->nullable()->comment('Ex.: Azul / M');
            $table->json('atributos')->nullable()->comment('Ex.: {"cor": "Azul", "tamanho": "M"}');
            $table->string('gtin', 14)->nullable()->index()->comment('EAN/GTIN, somente dígitos');
            $table->boolean('kit')->default(false)->index()->comment('Kit: estoque vem dos componentes');
            $table->unsignedInteger('custo_medio')->default(0)->comment('Centavos');
            $table->unsignedInteger('preco_referencia')->nullable()->comment('Centavos');
            $table->unsignedInteger('estoque_minimo')->default(0);
            $table->unsignedInteger('peso_gramas')->nullable();
            $table->decimal('altura_cm', 8, 2)->nullable();
            $table->decimal('largura_cm', 8, 2)->nullable();
            $table->decimal('comprimento_cm', 8, 2)->nullable();
            $table->boolean('ativo')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skus');
    }
};
