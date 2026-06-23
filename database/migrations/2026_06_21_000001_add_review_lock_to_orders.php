<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('reviewing_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewing_since')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['reviewing_by']);
            $table->dropColumn(['reviewing_by', 'reviewing_since']);
        });
    }
};
