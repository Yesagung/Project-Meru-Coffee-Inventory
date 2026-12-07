<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adjustment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opname_item_id')->nullable()->constrained('opname_items');
            $table->foreignId('weekly_entry_id')->nullable()->constrained('weekly_entries');
            $table->foreignId('material_id')->constrained('materials');
            $table->decimal('selisih', 12, 3);
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu')->index();
            $table->foreignId('diajukan_oleh')->constrained('users');
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $table->text('catatan_keputusan')->nullable();
            $table->timestamp('waktu_keputusan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adjustment_requests');
    }
};
