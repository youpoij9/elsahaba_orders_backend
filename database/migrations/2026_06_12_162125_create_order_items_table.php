<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('product_id')->constrained('products');
            $table->enum('unit', ['carton', 'dozen', 'item']);
            $table->decimal('ordered_qty', 10, 2);
            $table->decimal('actual_qty', 10, 2)->nullable();
            $table->enum('status', ['pending', 'prepared', 'shortage_unresolved', 'count_corrected', 'excess_returned', 'discrepancy']);
            $table->foreignId('claimed_by')->nullable()->constrained('users');
            $table->timestamp('claimed_at')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users');
            $table->timestamp('prepared_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
