<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // NF-e emitidas contra o CNPJ da empresa (compras de fornecedores), vindas da SEFAZ ou de upload do XML.
        Schema::create('notas_entrada', function (Blueprint $table) {
            $table->id();
            $table->char('chave', 44)->unique();
            $table->unsignedBigInteger('nsu')->nullable()->comment('NSU da distribuição de DF-e (nulo em upload)');
            $table->string('emitente_cnpj', 14)->index()->comment('CNPJ ou CPF do emitente, sem máscara');
            $table->string('emitente_nome');
            $table->unsignedInteger('numero');
            $table->unsignedSmallInteger('serie');
            $table->timestamp('emitida_em')->index();
            $table->unsignedBigInteger('valor_total')->comment('Centavos');
            $table->string('situacao', 20)->index()->comment('resumo | disponivel | importada | ignorada | cancelada');
            $table->string('origem', 10)->default('sefaz')->comment('sefaz | upload');
            $table->timestamp('ciencia_em')->nullable()->comment('Ciência da Operação registrada na SEFAZ');
            $table->longText('xml')->nullable()->comment('XML completo (procNFe); nulo enquanto só há o resumo');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas_entrada');
    }
};
