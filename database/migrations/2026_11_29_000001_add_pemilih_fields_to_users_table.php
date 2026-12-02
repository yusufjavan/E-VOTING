<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nim', 32)->nullable()->unique()->after('id');
            $table->string('angkatan', 10)->nullable()->after('email');
            $table->string('asal_instansi', 150)->nullable()->after('angkatan');
            $table->boolean('status_aktif')->default(true)->after('role');
            $table->timestamp('waktu_memilih')->nullable()->after('sudah_memilih');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nim']);
            $table->dropColumn([
                'nim',
                'angkatan',
                'asal_instansi',
                'status_aktif',
                'waktu_memilih',
            ]);
        });
    }
};
