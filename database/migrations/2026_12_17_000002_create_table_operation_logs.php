<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('table_operation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('operation', 30);
            $table->unsignedBigInteger('actor_id');
            $table->unsignedBigInteger('source_table_id');
            $table->unsignedBigInteger('destination_table_id')->nullable();
            $table->json('details');
            $table->timestamp('created_at');
            $table->index(['source_table_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_operation_logs');
    }
};
