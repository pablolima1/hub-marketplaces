<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome');
            $table->string('cpf_cnpj', 14)->comment('Sem máscara; CNPJ pode ser alfanumérico');
            $table->string('telefone', 11)->nullable()->comment('Somente dígitos');
            $table->string('email')->nullable();
            $table->string('cep', 8)->nullable()->comment('Somente dígitos');
            $table->string('logradouro')->nullable();
            $table->string('numero', 20)->nullable();
            $table->string('complemento')->nullable();
            $table->string('bairro')->nullable();
            $table->string('cidade')->nullable();
            $table->char('uf', 2)->nullable();
            $table->string('status', 20)->default('ativo')->index();
            $table->timestamps();

            $table->unique(['user_id', 'cpf_cnpj']);
            $table->index(['user_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
