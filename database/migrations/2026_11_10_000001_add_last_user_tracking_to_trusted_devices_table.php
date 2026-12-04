<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trusted_devices', function (Blueprint $table) {
            $table->foreignId('last_user_id')
                ->nullable()
                ->after('registered_by')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('last_user_logged_at')
                ->nullable()
                ->after('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('trusted_devices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_user_id');
            $table->dropColumn('last_user_logged_at');
        });
    }
};
