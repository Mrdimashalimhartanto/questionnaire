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
        Schema::create('broker_questionnaires', function (Blueprint $table) {
            $table->id();
            $table->string('qnr_id')->index(); // hasil auto-generate
            $table->unsignedBigInteger('broker_id');
            $table->string('external_id');
            $table->string('question_template_code'); // template_id
            $table->string('questionnaire_url');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broker_questionnaires');
    }
};
