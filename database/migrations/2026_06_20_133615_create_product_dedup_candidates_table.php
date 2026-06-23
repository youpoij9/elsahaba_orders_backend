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
        Schema::create('product_dedup_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id_a')->constrained('products')->onDelete('cascade');
            $table->foreignId('product_id_b')->constrained('products')->onDelete('cascade');
            $table->decimal('similarity_score', 4, 3);
            $table->string('status')->default('pending'); // pending | merged | dismissed
            $table->timestamps();
            
            // Ensure no duplicate pairs are inserted
            $table->unique(['product_id_a', 'product_id_b']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_dedup_candidates');
    }
};
