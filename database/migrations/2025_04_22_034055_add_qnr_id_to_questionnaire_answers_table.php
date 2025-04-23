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
        Schema::table('questionnaire_answers', function (Blueprint $table) {
            $table->string('qnr_id')->after('id');
            $table->foreign('qnr_id')->references('qnr_id')->on('questionnaire_instances')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questionnaire_answers', function (Blueprint $table) {
            $table->dropForeign(['qnr_id']);
            $table->dropColumn('qnr_id');
        });
    }
};
