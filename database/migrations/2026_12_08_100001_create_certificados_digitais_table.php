<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificados_digitais', function (Blueprint $table) {
            $table->id();
            $table->string('cnpj', 14)->index()->comment('Extraído do certificado, sem máscara');
            $table->string('titular')->comment('Nome do titular (CN do certificado)');
            $table->char('uf', 2)->comment('UF da empresa (cUFAutor na consulta à SEFAZ)');
            $table->timestamp('valido_ate');
            $table->longText('pfx')->comment('Arquivo .pfx em base64, criptografado com a APP_KEY');
            $table->text('senha')->comment('Criptografada com a APP_KEY');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificados_digitais');
    }
};
