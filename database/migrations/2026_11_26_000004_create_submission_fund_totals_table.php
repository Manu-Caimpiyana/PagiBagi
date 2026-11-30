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
        Schema::create('submission_fund_totals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('collection_submissions')->cascadeOnDelete();
            $table->foreignId('fund_id')->constrained('funds')->restrictOnDelete();
            $table->bigInteger('digital_amount')->default(0);
            $table->bigInteger('physical_amount')->default(0);
            $table->bigInteger('verified_amount')->nullable();
            $table->json('cash_breakdown')->nullable();
            $table->timestamps();

            $table->unique(['submission_id', 'fund_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submission_fund_totals');
    }
};
