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
        Schema::create('trs_pinjaman', function (Blueprint $table) {
            $table->string('nomor_pinjaman', 255)->primary();
            $table->string('nik', 255);
            $table->enum('status', ['1', '2', '3', '4', '5', '0', '-1'])->default('0')->comment('0: Pending, 1: Approved admin 1, 2: Approved admin 2, 3: Approved Ketua Umum, 4: Sudah di Transfer, 5: Pinjaman Selesai, -1: Ditolak');
            $table->integer('tenor_pinjaman');
            $table->integer('jumlah_paket_dipilih');
            $table->decimal('nominal_pinjaman', 15, 2);
            $table->decimal('bunga_pinjaman', 15, 2);
            $table->decimal('total_pinjaman', 15, 2);
            $table->text('tujuan_pinjaman');
            $table->enum('jenis_pengajuan', ['baru', 'top_up'])->default('baru');
            $table->text('catatan_approval')->nullable();
            $table->dateTime('tanggal_pengajuan')->useCurrent();
            $table->dateTime('tanggal_approval')->nullable();
            $table->string('periode_pencairan', 255)->nullable(); // ubah jadi periode_pencairan

            // Transfer-related fields for Admin Transfer role
            $table->decimal('nominal_transfer', 15, 2)->nullable()->comment('Nominal yang ditransfer (hanya diisi saat transfer dilakukan)');
            $table->string('bukti_transfer', 255)->nullable()->comment('File path bukti transfer (hanya bisa diupload oleh admin transfer)');
            $table->string('kesalahan_bukti_transfer', 255)->nullable()->comment('Kesalahan bukti transfer (hanya bisa diupload oleh admin transfer)');
            $table->dateTime('tanggal_salah_transfer')->nullable()->comment('Tanggal saat upload bukti transfer yang benar dilakukan');
            $table->dateTime('tanggal_transfer')->nullable()->comment('Tanggal saat transfer dilakukan');

            $table->enum('isactive', ['0', '1'])->default('1');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->string('user_create', 255)->nullable();
            $table->string('user_update', 255)->nullable();

            // Foreign key constraints
            $table->foreign('nik')->references('nik')->on('mst_anggota')->onUpdate('cascade')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trs_pinjaman');
    }
};
