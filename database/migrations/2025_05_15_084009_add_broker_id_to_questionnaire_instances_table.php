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
            if (!Schema::hasColumn('questionnaire_instances', 'broker_id')) {
                $table->unsignedBigInteger('broker_id')->nullable()->after('external_id');

                // Tambahkan foreign key jika ada tabel brokers
                $table->foreign('broker_id')->references('id')->on('brokers')->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questionnaire_instances', function (Blueprint $table) {
            if (Schema::hasColumn('questionnaire_instances', 'broker_id')) {
                $table->dropForeign(['broker_id']);
                $table->dropColumn('broker_id');
            }
        });
    }
};
