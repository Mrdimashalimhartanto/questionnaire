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
        Schema::create('callback_logs', function (Blueprint $table) {
            $table->id();
            $table->string('external_id')->nullable()->index(); // optional reference field
            $table->string('method', 10)->index();
            $table->string('path')->nullable();
            $table->text('query')->nullable();    // JSON encoded
            $table->text('headers')->nullable();  // JSON encoded
            $table->longText('payload')->nullable(); // raw body / JSON
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->integer('response_status')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('callback_logs');
    }
};
