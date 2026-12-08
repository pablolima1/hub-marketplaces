<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kit_componentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kit_sku_id')->constrained('skus')->cascadeOnDelete();
            $table->foreignId('componente_sku_id')->constrained('skus')->restrictOnDelete();
            $table->unsignedInteger('quantidade')->default(1)->comment('Unidades do componente em 1 kit');
            $table->timestamps();

            $table->unique(['kit_sku_id', 'componente_sku_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kit_componentes');
    }
};
