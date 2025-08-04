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
        Schema::create('advances', function (Blueprint $table) {
            $table->id();
            $table->string('account_no')
                ->unique();;
            $table->string('amount');
            $table->string('balance');
            $table->boolean('isActive')->default(true);
            $table->timestamps();
        });

        Schema::create('outstanding_balance', function(Blueprint $table) {
            $table->id();
            $table->string('account_no')
                ->unique();;
            $table->string('amount');
            $table->boolean('isActive')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outstanding_balance');
        Schema::dropIfExists('advances');
    }
};
