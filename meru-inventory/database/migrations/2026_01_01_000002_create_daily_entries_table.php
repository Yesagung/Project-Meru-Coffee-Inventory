<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials');
            $table->date('tanggal')->index();
            $table->decimal('stok_awal', 12, 3)->nullable();
            $table->decimal('penerimaan', 12, 3)->default(0);
            $table->decimal('terbuang', 12, 3)->default(0);
            $table->string('alasan_terbuang', 255)->nullable();
            $table->decimal('pemakaian', 12, 3);
            $table->decimal('stok_akhir', 12, 3)->nullable();
            $table->boolean('is_stok_kosong')->default(false);
            $table->string('catatan', 255)->nullable();
            $table->boolean('is_import')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['material_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_entries');
    }
};
