<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("
            ALTER TABLE `questionnaire_instances`
            MODIFY COLUMN `status` ENUM('pending','answered','cancelled','expired') NOT NULL DEFAULT 'pending'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Pastikan tidak ada row dengan status 'expired' agar rollback tidak gagal
        DB::table('questionnaire_instances')
            ->where('status', 'expired')
            ->update(['status' => 'pending']);

        // Kembalikan enum ke definisi semula tanpa 'expired'
        DB::statement("
            ALTER TABLE `questionnaire_instances`
            MODIFY COLUMN `status` ENUM('pending','answered','cancelled') NOT NULL DEFAULT 'pending'
        ");
    }
};
