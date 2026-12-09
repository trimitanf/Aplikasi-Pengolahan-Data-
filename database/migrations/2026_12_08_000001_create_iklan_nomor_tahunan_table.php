<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iklan_nomor_tahunan', function (Blueprint $table) {
            $table->unsignedSmallInteger('periode_tahun')->primary();
            $table->unsignedInteger('nomor_terakhir')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iklan_nomor_tahunan');
    }
};
