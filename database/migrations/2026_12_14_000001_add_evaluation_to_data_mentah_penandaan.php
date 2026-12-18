<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_mentah_penandaan', function (Blueprint $table) {
            $table->unsignedSmallInteger('hasil_evaluasi')->nullable();
            $table->json('rincian_tmk')->nullable();
            $table->date('waktu_evaluasi')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('data_mentah_penandaan', function (Blueprint $table) {
            $table->dropColumn(['hasil_evaluasi', 'rincian_tmk', 'waktu_evaluasi']);
        });
    }
};
