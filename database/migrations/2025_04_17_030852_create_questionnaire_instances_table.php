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
        Schema::create('questionnaire_instances', function (Blueprint $table) {
            $table->id();
            $table->string('qnr_id')->unique(); // hasil generate seperti QNR-00001
            $table->string('template_id'); // relasi ke template
            $table->string('external_id')->nullable();
            $table->string('questionnaire_name');
            $table->text('questionnaire_description')->nullable();
            $table->json('questionnaire_json')->nullable();
            $table->timestamps();

            // Foreign key ke questionnaires table (template)
            $table->foreign('template_id')
                ->references('questionnaire_id')
                ->on('questionnaires')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaire_instances');
    }
};
