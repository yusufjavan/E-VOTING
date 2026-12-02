<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD §8: status pemilih hanya menyimpan penanda sudah/belum memilih,
     * TANPA waktu pencoblosan. Kolom waktu_memilih dihapus agar suara tidak
     * dapat dicocokkan dengan urutan/waktu login pemilih.
     */
    public function up(): void
    {
        if (Schema::hasColumn('users', 'waktu_memilih')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('waktu_memilih');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'waktu_memilih')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('waktu_memilih')->nullable()->after('sudah_memilih');
            });
        }
    }
};
