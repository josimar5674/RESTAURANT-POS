<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_register_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number')->unique();
            $table->string('register_name', 100)->default('Caja principal');
            $table->date('business_date');
            $table->string('status', 20)->default('open')->index();
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->json('opening_balances')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_register_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('cash_register_sessions')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('type', 10);
            $table->decimal('amount', 12, 2);
            $table->decimal('delivered', 12, 2)->nullable();
            $table->decimal('change', 12, 2)->nullable();
            $table->text('description');
            $table->timestamps();
            $table->index(['session_id', 'type']);
        });

        Schema::create('cash_register_closings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('cash_register_sessions')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 1);
            $table->unsignedInteger('number');
            $table->json('sales_by_method');
            $table->json('movements_by_method');
            $table->json('expected_by_method');
            $table->json('counted_by_method');
            $table->json('difference_by_method');
            $table->decimal('total_difference', 12, 2)->default(0);
            $table->timestamp('closed_at');
            $table->timestamps();
            $table->index(['type', 'closed_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('cash_register_session_id')->nullable()
                ->after('checkout_account_id')
                ->constrained('cash_register_sessions')->nullOnDelete();
        });

        Schema::table('printers', function (Blueprint $table) {
            $table->boolean('opens_cash_drawer')->default(false)->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('printers', function (Blueprint $table) {
            $table->dropColumn('opens_cash_drawer');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_register_session_id');
        });
        Schema::dropIfExists('cash_register_closings');
        Schema::dropIfExists('cash_register_movements');
        Schema::dropIfExists('cash_register_sessions');
    }
};
