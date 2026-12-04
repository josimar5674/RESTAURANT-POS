<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checkout_accounts', function (Blueprint $table) {
            $table->string('tip_type', 20)->default('none')->after('total');
            $table->decimal('tip_percent', 5, 2)->default(0)->after('tip_type');
            $table->decimal('tip_amount', 12, 2)->default(0)->after('tip_percent');
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_account_id')->unique()
                ->constrained('checkout_accounts')->restrictOnDelete();
            $table->string('invoice_number')->unique();
            $table->json('payload');
            $table->timestamp('issued_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::table('checkout_accounts', function (Blueprint $table) {
            $table->dropColumn(['tip_type', 'tip_percent', 'tip_amount']);
        });
    }
};
