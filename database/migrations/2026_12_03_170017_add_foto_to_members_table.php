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
        if (! Schema::hasColumn('members', 'foto')) {
            Schema::table('members', function (Blueprint $table) {
                // Menambahkan kolom foto untuk menyimpan path berkas foto
                $table->string('foto')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('members', 'foto')) {
            Schema::table('members', function (Blueprint $table) {
                // Menghapus kolom foto saat migration di-rollback
                $table->dropColumn('foto');
            });
        }
    }
};