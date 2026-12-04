<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('trs_pelunasan', function (Blueprint $table) {
            $table->string('id_transaksi', 255)->primary();
            $table->string('nomor_pinjaman', 255);
            $table->string('nik', 255);
            $table->string('periode', 255);
            $table->float('nominal');
            $table->string('bukti', 255)->nullable();
            $table->enum('sts', ['pending', 'approve', 'rejected'])->default('pending');
            $table->enum('isactive', ['0', '1'])->default('1');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->string('user_create', 255)->nullable();
            $table->string('user_update', 255)->nullable();
            $table->foreign('nik')->references('nik')->on('mst_anggota')->onUpdate('cascade')->onDelete('restrict');
            $table->foreign(['nomor_pinjaman', 'nik', 'periode'])->references(['nomor_pinjaman', 'nik', 'periode'])->on('trs_cicilan')->onUpdate('cascade')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trs_pelunasan');
    }
};
