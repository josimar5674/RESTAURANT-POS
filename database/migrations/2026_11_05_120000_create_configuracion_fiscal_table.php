<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('configuracion_fiscal')) {
            return;
        }

        Schema::create('configuracion_fiscal', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_negocio');
            $table->string('razon_social')->nullable();
            $table->string('rtn');
            $table->string('direccion');
            $table->string('telefono');
            $table->string('serie')->nullable();
            $table->string('correo')->nullable();
            $table->string('cai');
            $table->string('factura_inicio');
            $table->string('factura_fin');
            $table->string('siguiente_numero');
            $table->date('fecha_limite');
            $table->string('logo')->nullable();
            $table->string('rango_autorizado')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_fiscal');
    }
};
