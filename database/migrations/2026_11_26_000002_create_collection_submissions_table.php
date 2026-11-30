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
        Schema::create('collection_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rombel_id')->constrained('rombels')->restrictOnDelete();
            $table->date('collection_date');
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->enum('status', ['draft', 'submitted', 'revision_requested', 'verified'])->default('draft');
            $table->boolean('physical_form_handed_over')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->json('status_history')->nullable();
            $table->timestamps();

            $table->unique(['rombel_id', 'collection_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collection_submissions');
    }
};
