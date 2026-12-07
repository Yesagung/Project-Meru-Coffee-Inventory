<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opnames', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_jadwal')->index();
            $table->date('tanggal_pelaksanaan')->nullable();
            $table->enum('kategori', ['minuman', 'makanan'])->index();
            $table->enum('status', ['terjadwal', 'selesai', 'terlewat'])->default('terjadwal')->index();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opnames');
    }
};
