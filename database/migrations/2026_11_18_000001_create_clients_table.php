<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('identity', 50)->nullable()->index();
            $table->string('document_type', 30)->nullable();
            $table->string('email')->nullable();
            $table->date('document_expiry_date')->nullable();
            $table->string('rtn', 50)->nullable()->index();
            $table->string('gender', 30)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('exempt_cc_number', 100)->nullable();
            $table->string('exonerated_cr_number', 100)->nullable();
            $table->string('sag_registration_number', 100)->nullable();
            $table->boolean('tax_exempt')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
