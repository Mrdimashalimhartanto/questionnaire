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
            $table->unsignedBigInteger('reissued_from_id')->nullable()->after('status');
            $table->unsignedBigInteger('reissued_to_id')->nullable()->after('reissued_from_id');
            $table->string('reissue_reason')->nullable()->after('reissued_to_id');
            $table->index('reissued_from_id');
            $table->index('reissued_to_id');
        });
    }

    /**b
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questionnaire_instances', function (Blueprint $table) {
            $table->dropIndex(['reissued_from_id']);
            $table->dropIndex(['reissued_to_id']);
            $table->dropColumn(['reissued_from_id', 'reissued_to_id', 'reissue_reason']);
        });
    }
};
