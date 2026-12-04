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
        Schema::create('trs_debitkredit', function (Blueprint $table) {
            $table->string('id_transaksi', 20)->primary();
            $table->date('tanggal');
            $table->enum('type', ['debit', 'kredit']);
            $table->float('nominal');
            $table->text('keterangan');
            $table->string('bukti_foto', 255)->nullable();
            $table->enum('isactive', ['0', '1'])->default('1');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->string('user_create', 255)->nullable();
            $table->string('user_update', 255)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trs_debitkredit');
    }
};
