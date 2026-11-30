<?php

namespace Database\Seeders;

use App\Models\Kandidat;
use App\Models\Suara;
use Illuminate\Database\Seeder;

class SuaraSeeder extends Seeder
{
    public function run(): void
    {
        if (Suara::query()->exists()) {
            return;
        }

        $kandidat1 = Kandidat::query()->where('nomor', 1)->first();
        $kandidat2 = Kandidat::query()->where('nomor', 2)->first();

        if (! $kandidat1 || ! $kandidat2) {
            return;
        }

        for ($i = 0; $i < 3; $i++) {
            Suara::create(['kandidat_id' => $kandidat1->id]);
        }

        for ($i = 0; $i < 2; $i++) {
            Suara::create(['kandidat_id' => $kandidat2->id]);
        }
    }
}
