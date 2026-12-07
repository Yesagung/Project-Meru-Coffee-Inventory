<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calc_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials');
            $table->char('bulan', 7)->index();
            $table->enum('versi', ['A', 'B']);
            $table->unsignedTinyInteger('n_hari');
            $table->decimal('d_rata', 12, 6);
            $table->decimal('d_maks', 12, 3);
            $table->unsignedTinyInteger('lead_time');
            $table->decimal('ss', 12, 6);
            $table->decimal('rop', 12, 6);
            $table->timestamp('dihitung_pada');
            $table->timestamps();

            $table->unique(['material_id', 'bulan', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calc_results');
    }
};
