<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('no')->nullable();
            $table->enum('kategori', ['minuman', 'makanan'])->index();
            $table->string('kelompok', 100)->nullable();
            $table->string('nama', 100)->unique();
            $table->boolean('is_kritis')->default(false)->index();
            $table->enum('mode_catat', ['harian', 'mingguan'])->index();
            $table->string('satuan_beli', 50)->nullable();
            $table->string('isi_per_satuan_beli', 100)->nullable();
            $table->string('satuan_catat', 50)->nullable();
            $table->decimal('konversi_ke_satuan_catat', 12, 3)->nullable();
            $table->enum('pic_kategori', ['minuman', 'makanan'])->index();
            $table->unsignedTinyInteger('lead_time_hari')->nullable();
            $table->string('status_data', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
