<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */

    // public function up(): void
    // {
    //     Schema::create('questionnaire_answers', function (Blueprint $table) {
    //         $table->id();

    //         // ✅ Referensi ke instance (QNR-ID)
    //         $table->string('qnr_id');
    //         $table->foreign('qnr_id')->references('qnr_id')->on('questionnaire_instances')->onDelete('cascade');

    //         // ✅ Referensi ke template asli (QTC-ID)
    //         $table->string('questionnaire_id');
    //         $table->foreign('questionnaire_id')->references('questionnaire_id')->on('questionnaires')->onDelete('cascade');

    //         // ✅ Jawaban user
    //         $table->longText('answers_json'); // Jawaban user dalam bentuk JSON

    //         $table->timestamps();
    //     });
    // }

    public function up(): void
    {
        Schema::create('questionnaire_answers', function (Blueprint $table) {
            $table->id();
            $table->string('questionnaire_id');
            $table->foreign('questionnaire_id')->references('questionnaire_id')->on('questionnaires')->onDelete('cascade');
            $table->longText('answers_json'); // Jawaban dalam bentuk JSON
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaire_answers');
    }
};
