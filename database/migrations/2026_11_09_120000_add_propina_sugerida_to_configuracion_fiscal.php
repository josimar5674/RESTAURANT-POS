<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('configuracion_fiscal') || Schema::hasColumn('configuracion_fiscal', 'propina_sugerida')) {
            return;
        }

        Schema::table('configuracion_fiscal', function (Blueprint $table) {
            $table->decimal('propina_sugerida', 5, 2)->default(10.00);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('configuracion_fiscal') && Schema::hasColumn('configuracion_fiscal', 'propina_sugerida')) {
            Schema::table('configuracion_fiscal', function (Blueprint $table) {
                $table->dropColumn('propina_sugerida');
            });
        }
    }
};
