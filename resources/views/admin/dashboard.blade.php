@php
    use Carbon\Carbon;
    use Illuminate\Support\Facades\Route;

    $firstName = explode(' ', trim(auth()->user()?->name ?? 'Ahmad'))[0] ?: 'Ahmad';

    $statusMap = [
        'berlangsung' => [
            'label' => 'Berlangsung',
            'badgeClass' => 'bg-[#A3E635] text-[#071A3E]',
        ],
        'belum_dimulai' => [
            'label' => 'Belum Dimulai',
            'badgeClass' => 'bg-amber-300 text-amber-950',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'badgeClass' => 'bg-slate-200 text-slate-800',
        ],
    ];
    $statusInfo = $statusMap[$statusPemilihan] ?? $statusMap['berlangsung'];

    $persentaseSudah = (float) ($statistik['persentase_sudah'] ?? 0);
    $persentaseBelum = (float) ($statistik['persentase_belum'] ?? 0);
    $persentaseDisplay = fmod($persentaseSudah, 1.0) === 0.0
        ? (string) (int) $persentaseSudah
        : number_format($persentaseSudah, 1, ',', '.');
    $persentaseBelumDisplay = fmod($persentaseBelum, 1.0) === 0.0
        ? (string) (int) $persentaseBelum
        : number_format($persentaseBelum, 1, ',', '.');

    // Donut SVG geometry
    $donutRadius = 68;
    $donutCircumference = 2 * M_PI * $donutRadius;
    $donutOffset = $donutCircumference * (1 - max(0, min(100, $persentaseSudah)) / 100);

    // Line/Area chart SVG geometry
    $chartWidth = 600;
    $chartHeight = 165;
    $padX = 18;
    $padTop = 20;
    $padBottom = 18;
    $plotWidth = $chartWidth - ($padX * 2);
    $plotHeight = $chartHeight - $padTop - $padBottom;

    $points = collect($aktivitasSuara ?? []);
    $maxJumlah = max(1, (int) ($points->max('jumlah') ?? 1));
    $countPoints = max(1, $points->count());

    $coords = $points->values()->map(function (array $item, int $index) use ($countPoints, $padX, $plotWidth, $padTop, $plotHeight, $maxJumlah): array {
        $x = $countPoints > 1
            ? $padX + ($index / ($countPoints - 1)) * $plotWidth
            : $padX + ($plotWidth / 2);
        $ratio = ((int) $item['jumlah']) / $maxJumlah;
        $y = $padTop + $plotHeight - ($ratio * $plotHeight);

        return [
            'x' => round($x, 1),
            'y' => round($y, 1),
            'label' => $item['label'],
            'jumlah' => (int) $item['jumlah'],
        ];
    });

    $polylinePoints = $coords->map(fn (array $c): string => "{$c['x']},{$c['y']}")->implode(' ');
    $baselineY = $padTop + $plotHeight;
    $areaPoints = $coords->isNotEmpty()
        ? "{$coords->first()['x']},{$baselineY} {$polylinePoints} {$coords->last()['x']},{$baselineY}"
        : '';

    // Format jadwal mulai & selesai
    $formatJadwal = function (?string $raw): string {
        if (empty($raw)) {
            return '-';
        }
        try {
            return Carbon::parse($raw)->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') . ' WIB';
        } catch (\Throwable) {
            return $raw;
        }
    };

    $pengumumanKategori = strtoupper((string) ($pengumumanTerbaru['kategori'] ?? 'JADWAL'));
    $pengumumanTanggal = '-';
    if (! empty($pengumumanTerbaru['dipublikasikan_pada'])) {
        try {
            $pengumumanTanggal = strtoupper(
                Carbon::parse((string) $pengumumanTerbaru['dipublikasikan_pada'])
                    ->setTimezone('Asia/Jakarta')
                    ->locale('id')
                    ->translatedFormat('d M Y')
            );
        } catch (\Throwable) {
            $pengumumanTanggal = '-';
        }
    }

    $pengaturanUrl = Route::has('admin.pengaturan.index') ? route('admin.pengaturan.index') : '#';
    $pengumumanUrl = Route::has('admin.pengumuman.index') ? route('admin.pengumuman.index') : '#';
@endphp

<x-layouts.admin title="Dashboard" heading="Dashboard">
    <div class="space-y-5">
        {{-- 1. Hero Summary Banner --}}
        <section
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#071A42] via-[#0B358C] to-[#0E46B8] px-6 py-6 text-white shadow-sm sm:px-8"
        >
            {{-- Subtle right-side grid pattern --}}
            <div
                class="pointer-events-none absolute inset-y-0 right-0 w-1/2 opacity-20"
                style="background-image: linear-gradient(to right, rgba(255,255,255,0.22) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.22) 1px, transparent 1px); background-size: 28px 28px;"
            ></div>

            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-white">Ringkasan pemilihan</h2>
                    <p class="mt-1.5 text-[13px] text-blue-100/90">
                        Selamat datang, {{ $firstName }}. Pantau jalannya demokrasi {{ $pengaturan['nama_organisasi'] ?? 'CSSMoRA' }}.
                    </p>
                </div>

                <div class="flex flex-col items-start gap-2 sm:items-end">
                    <span class="text-[10px] font-semibold uppercase tracking-[0.14em] text-blue-200">
                        {{ $tanggalHariIni }}
                    </span>
                    <span class="inline-flex items-center rounded-md px-3.5 py-1 text-xs font-bold shadow-xs {{ $statusInfo['badgeClass'] }}">
                        {{ $statusInfo['label'] }}
                    </span>
                </div>
            </div>
        </section>

        {{-- 2. Four KPI Stat Cards --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Card 1: Total Pemilih (Royal Blue Gradient) --}}
            <div class="rounded-2xl bg-gradient-to-br from-[#0B4CE0] to-[#07319E] p-5 text-white shadow-sm">
                <p class="text-[13px] font-medium text-blue-100">Total Pemilih</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-white">
                    {{ number_format($statistik['total_pemilih'], 0, ',', '.') }}
                </p>
                <p class="mt-3 text-xs text-blue-200/90">Anggota terdaftar</p>
            </div>

            {{-- Card 2: Sudah Memilih (Soft Lime Pastel) --}}
            <div class="rounded-2xl border border-[#DCECB8] bg-[#F1F9DF] p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Sudah Memilih</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">
                    {{ number_format($statistik['sudah_memilih'], 0, ',', '.') }}
                </p>
                <p class="mt-3 text-xs text-slate-600">{{ $persentaseDisplay }}% dari total pemilih</p>
            </div>

            {{-- Card 3: Belum Memilih (White) --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Belum Memilih</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">
                    {{ number_format($statistik['belum_memilih'], 0, ',', '.') }}
                </p>
                <p class="mt-3 text-xs text-slate-500">{{ $persentaseBelumDisplay }}% belum memilih</p>
            </div>

            {{-- Card 4: Total Kandidat (White) --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Total Kandidat</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">
                    {{ number_format($statistik['total_kandidat'], 0, ',', '.') }}
                </p>
                <p class="mt-3 text-xs text-slate-500">Pasangan kandidat</p>
            </div>
        </section>

        {{-- 3. Middle Charts Row --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- Left: Partisipasi Pemilih (Donut Chart) --}}
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs lg:col-span-5">
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800">Partisipasi pemilih</h3>
                    <p class="mt-0.5 text-xs text-slate-400">Setiap suara berarti.</p>
                </div>

                <div class="my-6 flex items-center justify-center">
                    <div class="relative flex h-44 w-44 items-center justify-center">
                        <svg class="h-full w-full -rotate-90" viewBox="0 0 180 180" aria-hidden="true">
                            <circle
                                cx="90"
                                cy="90"
                                r="{{ $donutRadius }}"
                                fill="none"
                                stroke="#EEF2F6"
                                stroke-width="20"
                            />
                            <circle
                                cx="90"
                                cy="90"
                                r="{{ $donutRadius }}"
                                fill="none"
                                stroke="#0047FF"
                                stroke-width="20"
                                stroke-dasharray="{{ round($donutCircumference, 2) }}"
                                stroke-dashoffset="{{ round($donutOffset, 2) }}"
                                stroke-linecap="butt"
                            />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-3xl font-bold tracking-tight text-[#0B42C1]">{{ $persentaseDisplay }}%</span>
                            <span class="text-[11px] font-medium text-slate-400">partisipasi</span>
                        </div>
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-center gap-6 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-[#0047FF]"></span>
                            Sudah memilih
                        </span>
                        <span class="inline-flex items-center gap-2">
                            <span class="h-2 w-2 rounded-full bg-slate-400"></span>
                            Belum memilih
                        </span>
                    </div>

                    <div class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-400">
                        {{ $statistik['sudah_memilih'] }} dari {{ $statistik['total_pemilih'] }} anggota telah memilih
                    </div>
                </div>
            </div>

            {{-- Right: Aktivitas Pemungutan Suara (Area/Line Chart) --}}
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs lg:col-span-7">
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800">Aktivitas pemungutan suara</h3>
                    <p class="mt-0.5 text-xs text-slate-400">
                        {{ $formatJadwal($pengaturan['waktu_mulai'] ?? null) }} &ndash; {{ $formatJadwal($pengaturan['waktu_selesai'] ?? null) }}
                    </p>

                    <div class="mt-4 flex items-baseline gap-2">
                        <span class="text-3xl font-bold tracking-tight text-slate-900">
                            {{ number_format($statistik['total_suara_masuk'], 0, ',', '.') }}
                        </span>
                        <span class="text-xs font-medium text-slate-500">suara masuk</span>
                    </div>
                </div>

                <div class="my-4">
                    <svg
                        class="h-44 w-full overflow-visible"
                        viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}"
                        preserveAspectRatio="none"
                        aria-label="Grafik aktivitas pemungutan suara"
                    >
                        <defs>
                            <linearGradient id="votingAreaGradient" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#D9EEAC" stop-opacity="0.8" />
                                <stop offset="100%" stop-color="#F3FAE3" stop-opacity="0.2" />
                            </linearGradient>
                        </defs>

                        @if ($areaPoints !== '')
                            <polygon points="{{ $areaPoints }}" fill="url(#votingAreaGradient)" />
                        @endif

                        @if ($polylinePoints !== '')
                            <polyline
                                points="{{ $polylinePoints }}"
                                fill="none"
                                stroke="#0A47D6"
                                stroke-width="2.5"
                                stroke-linejoin="round"
                                stroke-linecap="round"
                            />
                        @endif

                        @foreach ($coords as $point)
                            <circle
                                cx="{{ $point['x'] }}"
                                cy="{{ $point['y'] }}"
                                r="4.2"
                                fill="#FFFFFF"
                                stroke="#0A47D6"
                                stroke-width="2.2"
                            >
                                <title>{{ $point['label'] }}: {{ $point['jumlah'] }} suara</title>
                            </circle>
                        @endforeach
                    </svg>

                    {{-- Time Axis Labels --}}
                    <div class="mt-1 flex items-center justify-between px-2 text-[11px] text-slate-400">
                        @foreach ($coords as $idx => $point)
                            @if ($idx % 2 === 0)
                                <span>{{ $point['label'] }}</span>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                    Diperbarui pada {{ $diperbaruiPada }} WIB &bull; Pembaruan berkala
                </div>
            </div>
        </section>

        {{-- 4. Bottom Info Cards Row --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- Left: Pemilihan Aktif --}}
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs lg:col-span-6">
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800">Pemilihan aktif</h3>

                    <div class="mt-3">
                        <span class="inline-flex items-center rounded-md px-3 py-1 text-[11px] font-bold {{ $statusInfo['badgeClass'] }}">
                            {{ $statusInfo['label'] }}
                        </span>
                    </div>

                    <h4 class="mt-4 text-lg font-bold leading-snug text-[#0B42C1]">
                        {{ $pengaturan['nama_pemilihan'] ?? 'Ketua & Wakil Ketua CSSMoRA' }}
                    </h4>
                    <p class="mt-1 text-xs text-slate-400">
                        {{ $pengaturan['nama_organisasi'] ?? 'CSSMoRA' }} &middot; Periode aktif
                    </p>

                    <dl class="mt-5 space-y-2 border-t border-slate-100 pt-4 text-xs">
                        <div class="flex items-center justify-between gap-4 sm:justify-start">
                            <dt class="w-16 font-medium text-slate-400">Mulai</dt>
                            <dd class="font-medium text-slate-700">{{ $formatJadwal($pengaturan['waktu_mulai'] ?? null) }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-4 sm:justify-start">
                            <dt class="w-16 font-medium text-slate-400">Selesai</dt>
                            <dd class="font-medium text-slate-700">{{ $formatJadwal($pengaturan['waktu_selesai'] ?? null) }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="mt-6">
                    <a
                        href="{{ $pengaturanUrl }}"
                        class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                    >
                        Lihat pengaturan
                    </a>
                </div>
            </div>

            {{-- Right: Pengumuman Terbaru --}}
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xs lg:col-span-6">
                <div>
                    <h3 class="text-[15px] font-bold text-slate-800">Pengumuman terbaru</h3>

                    @if ($pengumumanTerbaru)
                        <p class="mt-3 text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                            {{ $pengumumanKategori }} / {{ $pengumumanTanggal }}
                        </p>

                        <h4 class="mt-2.5 text-lg font-bold leading-snug text-[#0B42C1]">
                            {{ $pengumumanTerbaru['judul'] ?? 'Informasi Pemilihan' }}
                        </h4>

                        <p class="mt-2.5 text-xs leading-relaxed text-slate-500">
                            {{ $pengumumanTerbaru['isi'] ?? '' }}
                        </p>
                    @else
                        <p class="mt-4 text-xs text-slate-400">Belum ada pengumuman yang dipublikasikan.</p>
                    @endif
                </div>

                <div class="mt-6">
                    <a
                        href="{{ $pengumumanUrl }}"
                        class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                    >
                        Lihat pengumuman
                    </a>
                </div>
            </div>
        </section>
    </div>
</x-layouts.admin>
