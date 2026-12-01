<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Pemungutan Suara</title>
    <style>
        @page {
            margin: 32px;
        }

        body {
            color: #172033;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
        }

        h1 {
            margin: 0 0 6px;
            color: #092050;
            font-size: 20px;
        }

        h2 {
            margin: 24px 0 10px;
            color: #092050;
            font-size: 14px;
        }

        .muted {
            color: #64748b;
        }

        .summary {
            margin-top: 18px;
            padding: 12px;
            background: #f1f5f9;
        }

        .summary span {
            display: inline-block;
            margin-right: 22px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 9px 8px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        th {
            background: #eff6ff;
            color: #092050;
        }

        .notice {
            margin-top: 22px;
            padding: 12px;
            border: 1px solid #fcd34d;
            background: #fffbeb;
        }

        .candidate-photo {
            width: 36px;
            height: 36px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <h1>Laporan Hasil Pemungutan Suara</h1>
    <p>{{ $laporan['nama_pemilihan'] }}</p>
    <p class="muted">{{ $laporan['status_label'] }} · {{ $laporan['dibuat_pada'] }}</p>

    <div class="summary">
        <span>Pemilih berhak: <strong>{{ number_format($laporan['statistik']['pemilih_berhak'], 0, ',', '.') }}</strong></span>
        <span>Suara masuk: <strong>{{ number_format($laporan['statistik']['suara_masuk'], 0, ',', '.') }}</strong></span>
        <span>Partisipasi: <strong>{{ number_format($laporan['statistik']['partisipasi'], 1, ',', '.') }}%</strong></span>
    </div>

    <h2>Perolehan suara kandidat</h2>
    <table>
        <thead>
            <tr>
                <th>Peringkat</th>
                <th>Kandidat</th>
                <th>Suara</th>
                <th>Persentase</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($laporan['peringkat'] as $kandidat)
                <tr>
                    <td>{{ $kandidat['peringkat'] }}</td>
                    <td>{{ $kandidat['nomor_label'] }} · {{ $kandidat['nama'] }}</td>
                    <td>{{ number_format($kandidat['jumlah_suara'], 0, ',', '.') }}</td>
                    <td>{{ number_format($kandidat['persentase'], 1, ',', '.') }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Belum ada hasil suara.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="notice">
        <strong>Urutan ini bukan penetapan pemenang.</strong><br>
        {{ $laporan['status_catatan'] }}
    </div>
</body>
</html>
