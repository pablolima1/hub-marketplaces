<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Memória da conferência: o código do produto na nota do fornecedor corresponde a qual SKU, e quantas
        // unidades do SKU vêm em 1 unidade da nota (ex.: 1 CX = 12 unidades).
        Schema::create('fornecedor_produtos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fornecedor_id')->constrained('fornecedores')->cascadeOnDelete();
            $table->string('codigo', 60)->comment('cProd da NF-e');
            $table->foreignId('sku_id')->constrained('skus')->cascadeOnDelete();
            $table->unsignedInteger('fator')->default(1)->comment('Unidades do SKU por unidade da nota');
            $table->timestamps();

            $table->unique(['fornecedor_id', 'codigo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fornecedor_produtos');
    }
};
