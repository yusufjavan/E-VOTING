<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $hasAsalInstansi = Schema::hasColumn('users', 'asal_instansi');

        // Akun Administrator default (login menggunakan NIA PBSB: ADMIN001)
        User::query()->updateOrCreate(
            ['nia_pbsb' => 'ADMIN001'],
            array_filter([
                'name' => 'Administrator CSSMoRA',
                'email' => null,
                'angkatan' => null,
                'jurusan' => null,
                'universitas' => null,
                'asal_instansi' => $hasAsalInstansi ? 'Pengurus Pusat CSSMoRA' : null,
                'password' => Hash::make('AdminCSSMoRA2026!'),
                'role' => 'admin',
                'sudah_memilih' => false,
            ], fn ($v, $k) => $k !== 'asal_instansi' || $hasAsalInstansi, ARRAY_FILTER_USE_BOTH)
        );

        $excelPath = base_path('data_dengan_password final.xlsx');
        if (! is_file($excelPath)) {
            $this->command?->warn("File Excel tidak ditemukan ({$excelPath}), menjalankan DummyUserSeeder sebagai gantinya.");
            $this->call(DummyUserSeeder::class);

            return;
        }

        $rows = $this->readXlsxRows($excelPath);
        $batch = [];
        $count = 0;

        foreach ($rows as $rowNumber => $row) {
            $nia = trim($row['C'] ?? '');
            $name = $this->cleanText($row['B'] ?? '');
            $angkatan = trim($row['D'] ?? '');
            $jurusan = $this->cleanText($row['E'] ?? '');
            $universitas = $this->cleanText($row['F'] ?? '');
            $plainPassword = trim($row['G'] ?? '');

            if ($nia === '' && $name === '' && $plainPassword === '') {
                continue;
            }

            if ($nia === '' || $name === '' || $plainPassword === '') {
                throw new RuntimeException("Data tidak lengkap pada baris Excel ke-{$rowNumber}.");
            }

            $record = [
                'nia_pbsb' => $nia,
                'name' => $name,
                'email' => null,
                'angkatan' => $angkatan !== '' ? $angkatan : null,
                'jurusan' => $jurusan !== '' ? $jurusan : null,
                'universitas' => $universitas !== '' ? $universitas : null,
                'password' => Hash::make($plainPassword),
                'role' => 'pemilih',
                'sudah_memilih' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($hasAsalInstansi) {
                $record['asal_instansi'] = $universitas !== '' ? $universitas : null;
            }
            $batch[] = $record;

            $count++;

            if (count($batch) >= 250) {
                $updateCols = ['name', 'email', 'angkatan', 'jurusan', 'universitas', 'password', 'role', 'updated_at'];
                if ($hasAsalInstansi) {
                    $updateCols[] = 'asal_instansi';
                }
                DB::table('users')->upsert($batch, ['nia_pbsb'], $updateCols);
                $batch = [];
            }
        }

        if ($batch !== []) {
            $updateCols = ['name', 'email', 'angkatan', 'jurusan', 'universitas', 'password', 'role', 'updated_at'];
            if ($hasAsalInstansi) {
                $updateCols[] = 'asal_instansi';
            }
            DB::table('users')->upsert($batch, ['nia_pbsb'], $updateCols);
        }

        $this->command?->info("Berhasil mengimpor {$count} pemilih + 1 admin (semua password di-hash).");
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readXlsxRows(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Gagal membuka arsip XLSX: {$path}");
        }

        $sharedStrings = [];
        $sharedXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlStr !== false) {
            $sharedXml = simplexml_load_string($sharedXmlStr);
            foreach ($sharedXml->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                } else {
                    $text = '';
                    foreach ($si->r as $run) {
                        $text .= (string) $run->t;
                    }
                    $sharedStrings[] = $text;
                }
            }
        }

        $sheetXmlStr = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXmlStr === false) {
            throw new RuntimeException('Worksheet sheet1.xml tidak ditemukan di dalam XLSX.');
        }

        $sheetXml = simplexml_load_string($sheetXmlStr);
        $rows = [];

        foreach ($sheetXml->sheetData->row as $row) {
            $rowIndex = (int) $row['r'];
            if ($rowIndex === 1) {
                continue;
            }

            $cells = [];
            foreach ($row->c as $cell) {
                $type = (string) $cell['t'];
                $val = isset($cell->v) ? (string) $cell->v : '';

                if ($type === 's') {
                    $val = $sharedStrings[(int) $val] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) $cell->is->t;
                }

                $col = preg_replace('/\d+/', '', (string) $cell['r']);
                $cells[$col] = $val;
            }

            $rows[$rowIndex] = $cells;
        }

        return $rows;
    }

    private function cleanText(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $value));
    }
}
