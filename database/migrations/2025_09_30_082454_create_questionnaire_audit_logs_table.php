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
        Schema::create('questionnaire_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('qnr_id')->index(); // QNR-xxxx
            $table->foreignId('user_id')->nullable()->index();
            $table->foreignId('broker_id')->nullable()->index();
            $table->string('attempt_type', 20); // 'access' | 'submit'
            $table->string('status', 20); // 'blocked' | 'allowed'
            $table->string('reason')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->text('user_agent')->nullable();
            $table->json('payload')->nullable(); // request body (safe fields only)
            $table->string('route')->nullable();
            $table->timestamps();
            // indexes
            $table->index(['qnr_id', 'attempt_type', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaire_audit_logs');
    }
};
