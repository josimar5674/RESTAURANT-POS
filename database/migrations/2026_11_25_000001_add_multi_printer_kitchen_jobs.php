<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_printers', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('printer_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['product_id', 'printer_id']);
        });

        $now = now();
        foreach (DB::table('products')->whereNotNull('printer_id')->get(['id', 'printer_id']) as $product) {
            DB::table('product_printers')->insertOrIgnore([
                'product_id' => $product->id,
                'printer_id' => $product->printer_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::create('order_item_printer_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            // Kept as an ID snapshot so deleting a printer does not erase its print history.
            $table->unsignedBigInteger('printer_id');
            $table->string('printer_name', 100);
            $table->string('ip_address', 45);
            $table->unsignedSmallInteger('port')->default(9100);
            $table->unsignedTinyInteger('paper_width_mm')->default(80);
            $table->string('status', 20)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
            $table->unique(['order_item_id', 'printer_id']);
            $table->index(['printer_id', 'status']);
        });

        // Before this change, the app only marked an order sent after all configured
        // printer sockets had succeeded. Preserve that known success for old orders.
        $legacyJobs = DB::table('order_items as items')
            ->join('product_printers as assignments', 'assignments.product_id', '=', 'items.product_id')
            ->join('printers', 'printers.id', '=', 'assignments.printer_id')
            ->whereNotNull('items.sent_to_kitchen_at')
            ->select([
                'items.id as order_item_id',
                'printers.id as printer_id',
                'printers.name as printer_name',
                'printers.ip_address',
                'printers.port',
                'printers.paper_width_mm',
                'items.sent_to_kitchen_at as printed_at',
            ])
            ->get();

        foreach ($legacyJobs as $job) {
            DB::table('order_item_printer_jobs')->insertOrIgnore([
                'order_item_id' => $job->order_item_id,
                'printer_id' => $job->printer_id,
                'printer_name' => $job->printer_name,
                'ip_address' => $job->ip_address,
                'port' => $job->port,
                'paper_width_mm' => $job->paper_width_mm,
                'status' => 'printed',
                'attempts' => 1,
                'printed_at' => $job->printed_at,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_printer_jobs');
        Schema::dropIfExists('product_printers');
    }
};
