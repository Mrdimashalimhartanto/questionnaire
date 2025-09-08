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
        Schema::table('questionnaires', function (Blueprint $table) {
            if (!Schema::hasColumn('questionnaires', 'broker_id')) {
                // nullable: biar admin bisa punya template global (tidak terikat broker)
                $table->foreignId('broker_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('brokers')   // FK ke tabel brokers.id
                    ->nullOnDelete()           // jika broker dihapus, set NULL (hindari cascade hapus template)
                    ->index();                 // index untuk filter cepat di Broker Panel
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questionnaires', function (Blueprint $table) {
            if (Schema::hasColumn('questionnaires', 'broker_id')) {
                $table->dropConstrainedForeignId('broker_id'); // drop FK + kolom
            }
        });
    }
};
