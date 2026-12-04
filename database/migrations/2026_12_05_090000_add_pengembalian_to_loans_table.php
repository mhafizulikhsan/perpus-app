<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambah kolom pengembalian pada tabel loans yang SUDAH berisi data.
     * Schema::table (bukan Schema::create) hanya mengubah struktur, data aman.
     *
     * Tabel loans di project ini sudah memiliki kolom tanggal_kembali
     * (nullable) sejak migration awal, jadi hanya kolom yang belum ada
     * yang ditambahkan. hasColumn() mencegah error "Duplicate column".
     */
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            // Tanggal buku benar-benar dikembalikan (boleh kosong selama dipinjam)
            if (! Schema::hasColumn('loans', 'tanggal_kembali')) {
                $table->date('tanggal_kembali')
                    ->nullable()
                    ->after('tanggal_kembali_rencana');
            }

            // Jumlah denda (rupiah); baris lama dan baru otomatis 0
            if (! Schema::hasColumn('loans', 'denda')) {
                $table->unsignedInteger('denda')->default(0);
            }
        });
    }

    /**
     * Membatalkan migration: hanya menghapus kolom denda, karena
     * tanggal_kembali berasal dari migration awal (create_loans_table).
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            if (Schema::hasColumn('loans', 'denda')) {
                $table->dropColumn('denda');
            }
        });
    }
};
