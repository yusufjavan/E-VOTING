@php
    // Hilangkan ",0" pada angka bulat: 60,0 menjadi 60.
    $persen = fn(float $n): string => rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
    $stat = $laporan['statistik'];
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Pemungutan Suara</title>
    <style>
        @@page {
            margin: 26px 30px;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
        }

        table {
            border-collapse: collapse;
        }

        h2 {
            font-size: 13px;
            margin: 0 0 8px 0;
            color: #071A42;
        }

        .judul-bagian {
            margin: 22px 0 8px 0;
        }

        .kecil {
            font-size: 9px;
            color: #64748b;
        }

        @if ($mode === 'pratinjau')
            body {
                background: #e2e8f0;
            }

            .kertas {
                max-width: 820px;
                margin: 20px auto;
                background: #ffffff;
                padding: 32px 40px;
                border: 1px solid #cbd5e1;
                /* Perbesar seluruh isi kertas agar nyaman dibaca di layar. */
                zoom: 1.3;
            }
        @endif
    </style>
</head>

<body>
    <div class="kertas">

        {{-- Kepala laporan --}}
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td style="background: #071A42; color: #ffffff; padding: 14px 16px;">
                    <div style="font-size: 9px; letter-spacing: 1px; color: #A3E635;">CSSMoRA E-VOTING</div>
                    <div style="font-size: 17px; font-weight: bold; margin-top: 3px;">Laporan Hasil Pemungutan Suara
                    </div>
                    <div style="font-size: 10px; margin-top: 4px; color: #dbeafe;">{{ $laporan['nama_pemilihan'] }}
                        @if ($laporan['periode'] !== '')
                            &bull; Periode {{ $laporan['periode'] }}
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 8px;">
            <tr>
                <td class="kecil">Dibuat pada {{ $laporan['dibuat_pada'] }}</td>
                <td class="kecil" align="right">Status: <strong>{{ $laporan['status_label'] }}</strong></td>
            </tr>
        </table>

        {{-- Ringkasan partisipasi --}}
        <div class="judul-bagian">
            <h2>Ringkasan partisipasi</h2>
        </div>
        <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
                <td width="33%" style="border: 1px solid #e2e8f0; padding: 10px 12px;">
                    <div class="kecil">Pemilih berhak</div>
                    <div style="font-size: 20px; font-weight: bold; color: #0B42C1; margin-top: 4px;">
                        {{ $stat['pemilih_berhak'] }}</div>
                    <div class="kecil">Anggota terdaftar</div>
                </td>
                <td width="1%"></td>
                <td width="32%" style="border: 1px solid #e2e8f0; padding: 10px 12px;">
                    <div class="kecil">Suara masuk</div>
                    <div style="font-size: 20px; font-weight: bold; color: #0B42C1; margin-top: 4px;">
                        {{ $stat['suara_masuk'] }}</div>
                    <div class="kecil">Seluruh suara valid</div>
                </td>
                <td width="1%"></td>
                <td width="33%" style="border: 1px solid #e2e8f0; padding: 10px 12px;">
                    <div class="kecil">Partisipasi</div>
                    <div style="font-size: 20px; font-weight: bold; color: #0B42C1; margin-top: 4px;">
                        {{ $persen($stat['partisipasi']) }}%</div>
                    <div class="kecil">{{ $stat['belum_memilih'] }} anggota belum memilih</div>
                </td>
            </tr>
        </table>

        {{-- Grafik perolehan suara --}}
        <div class="judul-bagian">
            <h2>Grafik perolehan suara kandidat</h2>
        </div>
        <div class="kecil" style="margin-bottom: 8px;">Panjang batang menunjukkan persentase dari seluruh suara valid
            (skala 0% - 100%).</div>

        @forelse ($laporan['kandidat'] as $k)
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 10px;">
                <tr>
                    <td width="64" valign="top">
                        @if (!empty($k['foto_data']))
                            <img src="{{ $k['foto_data'] }}" alt="" style="width: 56px; height: 40px;">
                        @else
                            <div
                                style="width: 56px; height: 40px; background: #DBEAFE; color: #1D4ED8; text-align: center; line-height: 40px; font-weight: bold; font-size: 13px;">
                                {{ $k['nomor_label'] }}</div>
                        @endif
                    </td>
                    <td valign="top">
                        <div style="font-size: 11px; font-weight: bold;">{{ $k['nomor_label'] }} &nbsp;
                            {{ $k['nama'] }}</div>
                        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 5px;">
                            <tr>
                                <td style="background: #EEF2F9; height: 16px;">
                                    <div
                                        style="width: {{ min(100, max(0, $k['persentase'])) }}%; height: 16px; background: {{ $k['warna'] }};">
                                    </div>
                                </td>
                                <td width="110" style="padding-left: 8px; font-size: 10px; font-weight: bold;">
                                    {{ $k['jumlah_suara'] }} suara / {{ $persen($k['persentase']) }}%
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        @empty
            <div class="kecil">Belum ada kandidat yang dipublikasikan.</div>
        @endforelse

        <table width="100%" cellpadding="0" cellspacing="0" style="margin-top: 6px; border-top: 1px solid #e2e8f0;">
            <tr>
                <td style="padding-top: 6px; font-weight: bold;">Total suara valid</td>
                <td align="right" style="padding-top: 6px; font-weight: bold;">{{ $laporan['total_suara_valid'] }}
                    suara</td>
            </tr>
        </table>

        {{-- Peringkat --}}
        <div class="judul-bagian">
            <h2>Peringkat sementara</h2>
        </div>
        <table width="100%" cellpadding="6" cellspacing="0" style="border: 1px solid #e2e8f0;">
            <tr style="background: #F1F5F9;">
                <td width="14%" style="font-weight: bold;">Peringkat</td>
                <td style="font-weight: bold;">Kandidat</td>
                <td width="18%" align="right" style="font-weight: bold;">Suara</td>
                <td width="16%" align="right" style="font-weight: bold;">Persentase</td>
            </tr>
            @forelse ($laporan['peringkat'] as $k)
                <tr>
                    <td style="border-top: 1px solid #e2e8f0;">
                        {{ str_pad((string) $k['peringkat'], 2, '0', STR_PAD_LEFT) }}</td>
                    <td style="border-top: 1px solid #e2e8f0;">{{ $k['nama'] }} <span class="kecil">(No. urut
                            {{ $k['nomor_label'] }})</span></td>
                    <td align="right" style="border-top: 1px solid #e2e8f0;">{{ $k['jumlah_suara'] }}</td>
                    <td align="right" style="border-top: 1px solid #e2e8f0;">{{ $persen($k['persentase']) }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="kecil" style="border-top: 1px solid #e2e8f0;">Tidak ada data.</td>
                </tr>
            @endforelse
        </table>
        <div class="kecil" style="margin-top: 6px;">Urutan ini bukan penetapan pemenang.</div>

        {{-- Catatan --}}
        <div class="judul-bagian">
            <h2>Catatan</h2>
        </div>
        <table width="100%" cellpadding="8" cellspacing="0" style="background: #F8FAFC; border: 1px solid #e2e8f0;">
            <tr>
                <td class="kecil" style="line-height: 1.6;">
                    {{ $laporan['status_catatan'] }}<br>
                    Laporan ini berisi ringkasan partisipasi dan perolehan suara kandidat, tanpa menghubungkan identitas
                    pemilih dengan pilihan kandidat.
                </td>
            </tr>
        </table>

    </div>
</body>

</html>
