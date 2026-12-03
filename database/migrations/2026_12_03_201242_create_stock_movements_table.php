<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Append-only ledger. Each row stores the balance after it was posted, so the stock
     * and its value at any past moment can be read without replaying history.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->decimal('quantity', 14, 3);
            $table->decimal('unit_cost', 14, 4);
            $table->decimal('balance_quantity', 14, 3);
            $table->decimal('balance_average_cost', 14, 4);
            $table->string('reference', 64)->nullable();
            $table->string('note')->nullable();
            $table->uuid('transfer_id')->nullable()->index();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['item_id', 'location_id', 'id']);
            $table->index('occurred_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
