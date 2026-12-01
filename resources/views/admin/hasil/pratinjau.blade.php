<x-layouts.admin title="Pratinjau Hasil" heading="Pratinjau Hasil">
    <div class="space-y-5">
        <section class="rounded-2xl bg-gradient-to-r from-[#071A42] via-[#0B358C] to-[#0E46B8] px-6 py-6 text-white shadow-sm sm:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">Laporan Hasil Pemungutan Suara</h2>
                    <p class="mt-1.5 text-[13px] text-blue-100/90">{{ $laporan['nama_pemilihan'] }}</p>
                    <p class="mt-1 text-xs text-blue-200">{{ $laporan['status_label'] }} · {{ $laporan['dibuat_pada'] }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.hasil.index') }}"
                        class="rounded-lg border border-white/30 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-white/10">
                        Kembali
                    </a>
                    <a href="{{ route('admin.hasil.ekspor-pdf') }}"
                        class="rounded-lg bg-[#A3E635] px-4 py-2.5 text-xs font-semibold text-[#071A3E] transition hover:bg-lime-300">
                        Ekspor PDF
                    </a>
                </div>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Pemilih berhak</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($laporan['statistik']['pemilih_berhak'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Suara masuk</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($laporan['statistik']['suara_masuk'], 0, ',', '.') }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Partisipasi</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($laporan['statistik']['partisipasi'], 1, ',', '.') }}%</p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h3 class="mb-5 text-lg font-bold text-slate-900">Grafik perolehan suara kandidat</h3>
            <div class="space-y-5">
                @forelse ($laporan['kandidat'] as $kandidat)
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-4 text-sm">
                            <span class="font-semibold text-slate-800">{{ $kandidat['nomor_label'] }} · {{ $kandidat['nama'] }}</span>
                            <span class="shrink-0 text-slate-600">
                                {{ number_format($kandidat['jumlah_suara'], 0, ',', '.') }} suara
                                ({{ number_format($kandidat['persentase'], 1, ',', '.') }}%)
                            </span>
                        </div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full" style="width: {{ max(0, min(100, $kandidat['persentase'])) }}%; background-color: {{ $kandidat['warna'] }}"></div>
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                        Belum ada kandidat atau suara yang dapat ditampilkan.
                    </p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">
            <p class="font-semibold">Urutan ini bukan penetapan pemenang.</p>
            <p class="mt-1">{{ $laporan['status_catatan'] }}</p>
        </section>
    </div>
</x-layouts.admin>
