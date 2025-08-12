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
        Schema::create('customer_payment_discount', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_discount_id')
                ->constrained('payment_discount')
                ->onCascade('delete');
            $table->string('account_no');
            $table->string('id_no')->nullable();
            $table->float('amount');
            $table->string('effective_date');
            $table->string('expired_date');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_payment_discount');
    }
};
