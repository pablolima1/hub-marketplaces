<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->foreignId('nota_entrada_id')->nullable()->unique()->after('fornecedor_id')
                ->constrained('notas_entrada')->nullOnDelete()
                ->comment('NF-e que originou a compra (uma nota vira no máximo uma compra)');
        });
    }

    public function down(): void
    {
        Schema::table('compras', function (Blueprint $table) {
            $table->dropConstrainedForeignId('nota_entrada_id');
        });
    }
};
