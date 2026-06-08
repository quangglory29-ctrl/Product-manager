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
        Schema::create('order_paypals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('paypal_order_id')->nullable()->index();
            $table->string('capture_id')->nullable()->index();
            $table->string('payer_id')->nullable()->index();
            $table->string('payment_status')->nullable();
            $table->string('refund_id')->nullable()->index();
            $table->text('approve_url')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->unique('order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_paypals');
    }
};
