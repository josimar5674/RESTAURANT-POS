<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->timestamp('modified_at')->nullable()->after('issued_at');
            $table->foreignId('modified_by')->nullable()->after('modified_at')
                ->constrained('users')->nullOnDelete();
        });

        Schema::create('invoice_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type', 20);
            $table->text('reason')->nullable();
            $table->json('previous_payload');
            $table->json('new_payload')->nullable();
            $table->json('changes')->nullable();
            $table->json('previous_payments')->nullable();
            $table->timestamps();
            $table->index(['invoice_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_revisions');
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('modified_by');
            $table->dropColumn('modified_at');
        });
    }
};
