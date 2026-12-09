<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modifier_options', function (Blueprint $table) {
            $table->decimal('price_adjustment', 10, 3)->default(0)->change();
        });

        Schema::table('order_item_modifiers', function (Blueprint $table) {
            $table->decimal('price_adjustment', 10, 3)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('order_item_modifiers', function (Blueprint $table) {
            $table->decimal('price_adjustment', 10, 2)->default(0)->change();
        });

        Schema::table('modifier_options', function (Blueprint $table) {
            $table->decimal('price_adjustment', 10, 2)->default(0)->change();
        });
    }
};
