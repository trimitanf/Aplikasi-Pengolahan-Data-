<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penandaan_targets', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->string('indikator', 150);
            $table->decimal('target', 14, 2);
            $table->string('satuan', 30);
            $table->unique(['tahun', 'indikator']);
        });
        Schema::create('penandaan_categories', function (Blueprint $table) {
            $table->id();
            $table->string('alias', 150)->unique();
            $table->string('kategori', 10);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penandaan_categories');
        Schema::dropIfExists('penandaan_targets');
    }
};
