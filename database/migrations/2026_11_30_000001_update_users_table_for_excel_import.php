<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();

            if (! Schema::hasColumn('users', 'angkatan')) {
                $table->string('angkatan', 10)->nullable()->after('nia_pbsb');
            }
            if (! Schema::hasColumn('users', 'jurusan')) {
                $table->string('jurusan', 100)->nullable()->after('angkatan');
            }
            if (! Schema::hasColumn('users', 'universitas')) {
                $table->string('universitas', 100)->nullable()->after('jurusan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $drop = array_values(array_filter(
                ['angkatan', 'jurusan', 'universitas'],
                fn (string $col): bool => Schema::hasColumn('users', $col)
            ));
            if ($drop !== []) {
                $table->dropColumn($drop);
            }
            $table->string('email')->nullable(false)->change();
        });
    }
};
