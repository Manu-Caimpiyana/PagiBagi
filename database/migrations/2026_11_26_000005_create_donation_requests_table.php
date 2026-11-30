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
        Schema::create('donation_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 50)->unique();
            $table->foreignId('requester_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_name');
            $table->enum('requester_type', ['siswa', 'warga_sekolah', 'warga_sekitar']);
            $table->string('requester_phone', 30);
            $table->string('title');
            $table->text('reason');
            $table->bigInteger('amount_requested');
            $table->bigInteger('amount_approved')->nullable();
            $table->foreignId('fund_id')->nullable()->constrained('funds')->nullOnDelete();
            $table->enum('status', ['pending_guru', 'pending_kepsek', 'approved', 'rejected', 'disbursed', 'cancelled'])->default('pending_guru');
            $table->string('document_path')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('donation_requests');
    }
};
