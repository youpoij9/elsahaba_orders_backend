<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_status_check');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status::text = ANY (ARRAY['awaiting_approval'::character varying, 'pending_preparation'::character varying, 'ready_for_review'::character varying, 'dispatched'::character varying, 'delivered'::character varying, 'rejected'::character varying]::text[]))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_status_check');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status::text = ANY (ARRAY['awaiting_approval'::character varying, 'pending_preparation'::character varying, 'ready_for_review'::character varying, 'dispatched'::character varying, 'delivered'::character varying]::text[]))");
    }
};
