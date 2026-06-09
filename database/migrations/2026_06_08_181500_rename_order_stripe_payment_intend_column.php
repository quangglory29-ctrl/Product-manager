<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('order_stripes') && Schema::hasColumn('order_stripes', 'payment_intend_id') && ! Schema::hasColumn('order_stripes', 'payment_intent_id')) {
            DB::statement('ALTER TABLE order_stripes RENAME COLUMN payment_intend_id TO payment_intent_id');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('order_stripes') && Schema::hasColumn('order_stripes', 'payment_intent_id') && ! Schema::hasColumn('order_stripes', 'payment_intend_id')) {
            DB::statement('ALTER TABLE order_stripes RENAME COLUMN payment_intent_id TO payment_intend_id');
        }
    }
};