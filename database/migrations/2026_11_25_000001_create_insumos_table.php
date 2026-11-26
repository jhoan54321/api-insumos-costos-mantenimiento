<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pagos_insumos');
        Schema::dropIfExists('insumos');

        Schema::create('insumos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_mantenimiento');
            $table->string('documento_tecnico', 30);
            $table->string('descripcion', 255);
            $table->decimal('costo', 12, 2);
            $table->enum('estado', ['Pendiente', 'Aprobado/Pagado'])->default('Pendiente');
            $table->timestamp('fecha_registro')->useCurrent();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insumos');
    }
};
