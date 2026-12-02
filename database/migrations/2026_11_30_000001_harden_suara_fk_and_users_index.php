<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->index(['role', 'status_aktif', 'sudah_memilih'], 'users_role_aktif_memilih_index');
        });

        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('suara', function (Blueprint $table) {
                $table->dropForeign(['kandidat_id']);
                $table->foreign('kandidat_id')
                    ->references('id')
                    ->on('kandidat')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('suara', function (Blueprint $table) {
                $table->dropForeign(['kandidat_id']);
                $table->foreign('kandidat_id')
                    ->references('id')
                    ->on('kandidat')
                    ->cascadeOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_aktif_memilih_index');
        });
    }
};
