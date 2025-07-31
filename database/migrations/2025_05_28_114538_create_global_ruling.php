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
        Schema::create('global_ruling', function (Blueprint $table) {
            $table->id();
            $table->string('due_date'); # 1 - 30 || LAST DAY OF MONTH
            $table->string('disconnection_date'); # 1 - 30 || LAST DAY OF MONTH
            $table->string('disconnection_rule');
            $table->string('snr_dc_rule');
            $table->string('penalty_percentage');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('global_ruling');
    }
};
