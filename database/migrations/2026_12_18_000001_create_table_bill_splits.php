<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('table_bill_splits', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_id')->unique();
            $table->unsignedBigInteger('table_id');
            $table->json('account_ids');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_bill_splits');
    }
};
