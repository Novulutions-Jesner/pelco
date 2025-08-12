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
        Schema::create('payment_breakdowns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', [
                'percentage',
                'fixed'
            ]);
            $table->float('amount');
            $table->boolean('isActive')->default(true);
            $table->boolean('is_show_when_zero')->default(true);
            $table->boolean('is_deduction')->default(false);
            $table->timestamps();
        });

        Schema::create('customer_payment_breakdown', function(Blueprint $table) {
            $table->id();
            $table->foreignId('payment_breakdown_id')
                ->constrained('payment_breakdowns')
                ->onCascade('delete');
            $table->string('account_no');
            $table->string('due_from');
            $table->string('due_to');
            $table->float('amount');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_payment_breakdown');
        Schema::dropIfExists('payment_breakdowns');
    }
};
