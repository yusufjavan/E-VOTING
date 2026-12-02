<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kandidat', function (Blueprint $table) {
            $table->string('nama_wakil')->nullable()->change();
            $table->string('tagline')->nullable()->change();
            $table->string('latar_ketua')->nullable()->change();
            $table->string('latar_wakil')->nullable()->change();
            $table->string('visi_singkat')->nullable()->change();
            $table->text('visi_utama')->nullable()->change();
            $table->string('foto_path')->nullable()->after('foto');
            $table->string('status', 32)->default('dipublikasikan')->after('program_kerja');
        });

        Schema::table('pengumuman', function (Blueprint $table) {
            $table->string('kategori', 64)->default('Informasi')->after('isi');
            $table->timestamp('dipublikasikan_pada')->nullable()->after('tanggal');
        });

        Schema::table('pengaturan_pemilihan', function (Blueprint $table) {
            $table->json('pengaturan')->nullable()->after('selesai');
        });
    }

    public function down(): void
    {
        Schema::table('kandidat', function (Blueprint $table) {
            $table->dropColumn(['foto_path', 'status']);
        });

        Schema::table('pengumuman', function (Blueprint $table) {
            $table->dropColumn(['kategori', 'dipublikasikan_pada']);
        });

        Schema::table('pengaturan_pemilihan', function (Blueprint $table) {
            $table->dropColumn('pengaturan');
        });
    }
};
