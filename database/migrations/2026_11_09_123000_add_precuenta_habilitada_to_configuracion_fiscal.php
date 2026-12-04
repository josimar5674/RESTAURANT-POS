<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('configuracion_fiscal') || Schema::hasColumn('configuracion_fiscal', 'precuenta_habilitada')) {
            return;
        }

        Schema::table('configuracion_fiscal', function (Blueprint $table) {
            $table->boolean('precuenta_habilitada')->default(true);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('configuracion_fiscal') && Schema::hasColumn('configuracion_fiscal', 'precuenta_habilitada')) {
            Schema::table('configuracion_fiscal', function (Blueprint $table) {
                $table->dropColumn('precuenta_habilitada');
            });
        }
    }
};
