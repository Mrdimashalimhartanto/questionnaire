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
        Schema::create('questionnaire_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('qnr_id')->index();
            $table->unsignedBigInteger('broker_id')->nullable()->index();
            $table->string('customer_contact')->nullable();
            $table->string('channel')->nullable(); // whatsapp, email
            $table->text('message')->nullable();
            $table->string('status')->default('pending'); // pending, sent, failed
            $table->json('meta')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaire_notifications');
    }
};
