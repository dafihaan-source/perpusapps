<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menjalankan migration: menambah dua kolom baru pada tabel loans.
     */
    public function up(): void
    {
        // Schema::table (bukan Schema::create) karena tabel loans SUDAH ada.
        Schema::table('loans', function (Blueprint $table) {
            // Tanggal buku benar-benar dikembalikan (boleh kosong)
            $table->date('tanggal_kembali')
                ->nullable()
                ->after('tanggal_kembali_rencana');

            // Jumlah denda dalam rupiah, bawaan 0
            $table->unsignedInteger('denda')
                ->default(0)
                ->after('status');
        });
    }

    /**
     * Membatalkan migration (dipakai oleh php artisan migrate:rollback).
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['tanggal_kembali', 'denda']);
        });
    }
};