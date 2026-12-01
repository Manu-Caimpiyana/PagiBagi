<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE funds MODIFY COLUMN status ENUM('active', 'inactive', 'draft', 'pending_approval', 'rejected', 'completed', 'cancelled') NOT NULL DEFAULT 'active'");
            DB::table('funds')->where('status', '!=', 'active')->update(['status' => 'inactive']);
            DB::statement("ALTER TABLE funds MODIFY COLUMN status ENUM('active', 'inactive') NOT NULL DEFAULT 'active'");

            DB::table('funds')->where('type', 'campaign')->delete();
            DB::statement("ALTER TABLE funds MODIFY COLUMN type ENUM('masjid', 'pagi_berbagi') NOT NULL");
        } else {
            DB::table('funds')->where('type', 'campaign')->delete();
        }

        Schema::table('funds', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropUnique(['slug']);
        });

        Schema::table('funds', function (Blueprint $table): void {
            $table->dropColumn([
                'slug',
                'target_amount',
                'start_date',
                'end_date',
                'cover_path',
                'approved_at',
                'rejection_note',
            ]);
        });

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            Schema::table('funds', function (Blueprint $table): void {
                $table->enum('type', ['masjid', 'pagi_berbagi'])->change();
                $table->enum('status', ['active', 'inactive'])->default('active')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        Schema::table('funds', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique()->after('type');
            $table->bigInteger('target_amount')->nullable()->after('description');
            $table->date('start_date')->nullable()->after('target_amount');
            $table->date('end_date')->nullable()->after('start_date');
            $table->string('cover_path')->nullable()->after('status');
            $table->foreignId('created_by')->nullable()->after('cover_path')->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('rejection_note')->nullable()->after('approved_at');
        });

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE funds MODIFY COLUMN type ENUM('masjid', 'pagi_berbagi', 'campaign') NOT NULL");
            DB::statement("ALTER TABLE funds MODIFY COLUMN status ENUM('draft', 'pending_approval', 'active', 'rejected', 'completed', 'cancelled') NOT NULL DEFAULT 'draft'");
        } else {
            Schema::table('funds', function (Blueprint $table): void {
                $table->enum('type', ['masjid', 'pagi_berbagi', 'campaign'])->change();
                $table->enum('status', ['draft', 'pending_approval', 'active', 'rejected', 'completed', 'cancelled'])->default('draft')->change();
            });
        }
    }
};
