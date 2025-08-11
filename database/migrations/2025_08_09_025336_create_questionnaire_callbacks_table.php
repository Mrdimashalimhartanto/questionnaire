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
        Schema::create('questionnaire_callbacks', function (Blueprint $table) {
            $table->id();
            $table->string('qnr_id')->index();
            $table->string('external_id')->nullable()->index();
            $table->string('template_id')->nullable();
            $table->boolean('is_answered')->default(false);
            $table->string('status')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->json('answers_json')->nullable();
            $table->json('headers_json')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaire_callbacks');
    }
};
