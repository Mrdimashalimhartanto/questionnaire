<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('questionnaire_instances', function (Blueprint $table) {
            $table->enum('status', ['pending', 'answered', 'cancelled'])->default('pending')->after('qnr_id');
            $table->text('cancel_reason')->nullable()->after('status');
            $table->timestamp('cancelled_at')->nullable()->after('cancel_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questionnaire_instances', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'cancel_reason',
                'cancelled_at',
            ]);
        });
    }
};
