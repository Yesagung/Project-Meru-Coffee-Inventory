<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opname_id')->constrained('opnames')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials');
            $table->decimal('stok_sistem', 12, 3);
            $table->decimal('stok_fisik', 12, 3);
            $table->decimal('selisih', 12, 3);
            $table->timestamps();

            $table->unique(['opname_id', 'material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opname_items');
    }
};
