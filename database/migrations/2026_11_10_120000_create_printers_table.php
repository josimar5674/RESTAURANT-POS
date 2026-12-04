<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('ip_address', 45);
            $table->unsignedSmallInteger('port')->default(9100);
            $table->unsignedTinyInteger('paper_width_mm')->default(80);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['ip_address', 'port']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('printers');
    }
};
