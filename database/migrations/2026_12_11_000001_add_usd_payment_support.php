<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->decimal('exchange_rate', 12, 4)->nullable()->after('code');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('foreign_amount', 12, 2)->nullable()->after('amount');
            $table->char('currency_code', 3)->nullable()->after('foreign_amount');
            $table->decimal('exchange_rate', 12, 4)->nullable()->after('currency_code');
        });

        if (!DB::table('payment_methods')->where('code', 'usd')->exists()) {
            DB::table('payment_methods')->insert([
                'uuid' => (string) Str::uuid(),
                'name' => 'Dólares',
                'code' => 'usd',
                'exchange_rate' => null,
                'requires_reference' => false,
                'active' => true,
                'sort_order' => 90,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('payment_methods')->where('code', 'usd')->update([
                'name' => 'Dólares',
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['foreign_amount', 'currency_code', 'exchange_rate']);
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn('exchange_rate');
        });

    }
};
