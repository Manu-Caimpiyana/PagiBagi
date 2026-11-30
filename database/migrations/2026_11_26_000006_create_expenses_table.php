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
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fund_id')->constrained('funds')->restrictOnDelete();
            $table->foreignId('donation_request_id')->nullable()->constrained('donation_requests')->nullOnDelete();
            $table->string('title');
            $table->enum('purpose_type', ['bantuan_siswa', 'bantuan_warga', 'kegiatan', 'pembangunan_masjid', 'operasional', 'lainnya']);
            $table->text('description')->nullable();
            $table->string('beneficiary_name');
            $table->date('expense_date');
            $table->bigInteger('total_amount');
            $table->enum('status', ['draft', 'pending_approval', 'approved', 'rejected', 'cancelled'])->default('draft');
            $table->boolean('is_public')->default(true);
            $table->string('proof_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_note')->nullable();
            $table->string('receipt_number', 100)->nullable()->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
