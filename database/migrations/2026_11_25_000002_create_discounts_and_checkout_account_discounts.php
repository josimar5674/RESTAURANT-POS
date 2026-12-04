<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createIfMissing('discounts', [
            'id', 'name', 'type', 'value', 'active', 'created_at', 'updated_at',
        ], function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('type', 20); // percentage | fixed
            $table->decimal('value', 12, 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        $this->createIfMissing('checkout_account_discounts', [
            'id', 'checkout_account_id', 'discount_id', 'user_id', 'name', 'type',
            'value', 'eligible_base', 'amount', 'created_at', 'updated_at',
        ], function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('discount_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('type', 20);
            $table->decimal('value', 12, 2);
            $table->decimal('eligible_base', 12, 2)->default(0);
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });

        $this->createIfMissing('checkout_account_discount_items', [
            'id', 'checkout_account_discount_id', 'order_item_id', 'eligible_base',
            'discount_amount', 'tax_reduction', 'created_at', 'updated_at',
        ], function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_account_discount_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->decimal('eligible_base', 12, 2);
            $table->decimal('discount_amount', 12, 2);
            $table->decimal('tax_reduction', 12, 2);
            $table->timestamps();
            $table->unique(['checkout_account_discount_id', 'order_item_id'], 'account_discount_item_unique');
        });
    }

    private function createIfMissing(string $tableName, array $requiredColumns, callable $definition): void
    {
        if (Schema::hasTable($tableName)) {
            $existingColumns = Schema::getColumnListing($tableName);
            $missingColumns = array_diff($requiredColumns, $existingColumns);

            if ($missingColumns !== []) {
                throw new RuntimeException(sprintf(
                    'La tabla "%s" ya existe, pero le faltan estas columnas: %s. No se modificó ni eliminó ningún dato.',
                    $tableName,
                    implode(', ', $missingColumns),
                ));
            }

            return;
        }

        Schema::create($tableName, $definition);
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_account_discount_items');
        Schema::dropIfExists('checkout_account_discounts');
        Schema::dropIfExists('discounts');
    }
};
