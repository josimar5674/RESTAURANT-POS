<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('trace_id')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('route_name')->nullable();
            $table->string('action')->nullable();
            $table->string('endpoint', 255);
            $table->string('http_method', 10);
            $table->unsignedSmallInteger('status_code');
            $table->string('result', 24)->index();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->json('route_params')->nullable();
            $table->json('request_fields')->nullable();
            $table->json('response_fields')->nullable();
            $table->string('summary', 500)->nullable();
            $table->string('exception_class')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['created_at', 'status_code']);
            $table->index(['endpoint', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_transactions');
    }
};
