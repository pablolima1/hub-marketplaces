<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Controle da distribuição de DF-e por CNPJ: continua valendo quando o certificado é renovado.
        Schema::create('dfe_sincronizacoes', function (Blueprint $table) {
            $table->id();
            $table->string('cnpj', 14)->unique();
            $table->unsignedBigInteger('ultimo_nsu')->default(0)->comment('Último NSU lido');
            $table->unsignedBigInteger('maximo_nsu')->default(0)->comment('Maior NSU disponível na última resposta');
            $table->timestamp('ultima_consulta_em')->nullable();
            $table->timestamp('proxima_consulta_em')->nullable()->comment('A SEFAZ bloqueia consultas seguidas sem documentos novos');
            $table->string('ultimo_status', 10)->nullable()->comment('cStat da última resposta');
            $table->string('ultima_mensagem')->nullable()->comment('xMotivo ou erro da última consulta');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dfe_sincronizacoes');
    }
};
