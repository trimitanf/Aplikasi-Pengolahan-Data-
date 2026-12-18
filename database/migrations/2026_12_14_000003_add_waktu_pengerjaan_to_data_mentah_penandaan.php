<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_mentah_penandaan', function (Blueprint $table) {
            $table->dateTime('waktu_pengerjaan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('data_mentah_penandaan', function (Blueprint $table) {
            $table->dropColumn('waktu_pengerjaan');
        });
    }
};
