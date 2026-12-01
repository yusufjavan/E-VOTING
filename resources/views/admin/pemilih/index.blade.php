@php
    $persentaseSudah = (float) ($statistik['persentase_sudah'] ?? 0);
    $persentaseBelum = (float) ($statistik['persentase_belum'] ?? 0);
    $persentaseSudahDisplay = fmod($persentaseSudah, 1.0) === 0.0
        ? (string) (int) $persentaseSudah
        : number_format($persentaseSudah, 1, ',', '.');
    $persentaseBelumDisplay = fmod($persentaseBelum, 1.0) === 0.0
        ? (string) (int) $persentaseBelum
        : number_format($persentaseBelum, 1, ',', '.');

    $hasActiveFilters = collect($filters)->filter(fn (string $v): bool => $v !== '')->isNotEmpty();

    $fromItem = $pemilihPage->firstItem() ?? 0;
    $toItem = $pemilihPage->lastItem() ?? 0;
    $totalFiltered = $pemilihPage->total();
@endphp

<x-layouts.admin title="Manajemen Pemilih" heading="Manajemen Pemilih">
    <div
        class="space-y-5"
        x-data="{
            showCreateModal: {{ $errors->any() && old('_form_type') === 'create' ? 'true' : 'false' }},
            showDetailModal: false,
            showEditModal: false,
            showExportModal: false,
            selectedVoter: null,
            editAction: '',
            deleteAction: '',
            openDetail(voter) {
                this.selectedVoter = voter;
                this.showDetailModal = true;
            },
            openEdit(voter, editUrl, deleteUrl) {
                this.selectedVoter = { ...voter };
                this.editAction = editUrl;
                this.deleteAction = deleteUrl;
                this.showEditModal = true;
            }
        }"
    >
        {{-- Flash Messages --}}
        @if (session('status'))
            <div class="flex items-center justify-between rounded-xl border border-[#DCECB8] bg-[#F1F9DF] px-4 py-3 text-xs font-medium text-[#071A3E]">
                <span>{{ session('status') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-slate-500 hover:text-slate-800">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-800">&times;</button>
            </div>
        @endif

        {{-- 1. Hero Banner --}}
        <section class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#071A42] via-[#0B358C] to-[#0E46B8] px-6 py-6 text-white shadow-sm sm:px-8">
            <div
                class="pointer-events-none absolute inset-y-0 right-0 w-1/2 opacity-20"
                style="background-image: linear-gradient(to right, rgba(255,255,255,0.22) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.22) 1px, transparent 1px); background-size: 28px 28px;"
            ></div>

            <div class="relative">
                <h2 class="text-2xl font-bold tracking-tight text-white">Manajemen Pemilih</h2>
                <p class="mt-1.5 text-[13px] text-blue-100/90">
                    Kelola data anggota yang memiliki hak suara dalam pemilihan CSSMoRA.
                </p>
            </div>
        </section>

        {{-- 2. Three KPI Stat Cards --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-2xl bg-gradient-to-br from-[#0B4CE0] to-[#07319E] p-5 text-white shadow-sm">
                <p class="text-[13px] font-medium text-blue-100">Total Pemilih</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-white">
                    {{ number_format($statistik['total_pemilih'], 0, ',', '.') }}
                </p>
                <p class="mt-3 text-xs text-blue-200/90">Anggota terdaftar</p>
            </div>

            <div class="rounded-2xl border border-[#DCECB8] bg-[#F1F9DF] p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Sudah Memilih</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">
                    {{ number_format($statistik['sudah_memilih'], 0, ',', '.') }}
                </p>
                <p class="mt-3 text-xs text-slate-600">{{ $persentaseSudahDisplay }}% partisipasi</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Belum Memilih</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">
                    {{ number_format($statistik['belum_memilih'], 0, ',', '.') }}
                </p>
                <p class="mt-3 text-xs text-slate-500">{{ $persentaseBelumDisplay }}% belum memilih</p>
            </div>

        </section>

        {{-- 3. Action Buttons --}}
        <div class="flex flex-wrap items-center gap-3">
            <button
                type="button"
                @click="showCreateModal = true"
                style="background-color: #A3E635; color: #071A3E;"
                class="inline-flex items-center gap-2 rounded-xl border border-[#8FD11F] bg-[#A3E635] px-4 py-2.5 text-xs font-bold text-[#071A3E] shadow-sm transition hover:bg-[#93D825] focus:outline-none focus:ring-2 focus:ring-[#A3E635]/50"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah pemilih</span>
            </button>

            <button
                type="button"
                @click="showExportModal = true"
                style="background-color: #FFFFFF; color: #071A3E;"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-[#071A3E] shadow-2xs transition hover:border-[#0B4CE0]/40 hover:bg-slate-50"
            >
                <svg class="h-3.5 w-3.5 text-[#0B42C1]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                </svg>
                <span>Ekspor data</span>
            </button>
        </div>

        {{-- 4. Table Card --}}
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs sm:p-6">
            {{-- Single-Row Search & Dropdown Filter Bar --}}
            <form id="pemilih-filter-form" method="GET" action="{{ route('admin.pemilih.index') }}">
                <div class="flex flex-nowrap items-center gap-2.5 overflow-x-auto rounded-xl border border-slate-100 bg-[#F8FAFC] p-3">
                    {{-- Pencarian --}}
                    <div class="relative min-w-[200px] flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                            </svg>
                        </span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $filters['q'] }}"
                            placeholder="Cari nama atau NIA PBSB..."
                            class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-9 pr-3.5 text-xs text-slate-700 placeholder:text-slate-400 transition focus:border-[#0B4CE0] focus:ring-[#0B4CE0]"
                        >
                    </div>

                    {{-- Filter Asal Instansi --}}
                    <div class="min-w-[180px] flex-1">
                        <select
                            name="instansi"
                            onchange="this.form.submit()"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-[#0B4CE0] focus:ring-[#0B4CE0]"
                        >
                            <option value="">Semua Asal Instansi</option>
                            @foreach ($instansiOptions as $instansi)
                                <option value="{{ $instansi }}" @selected($filters['instansi'] === $instansi)>
                                    {{ $instansi }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Status Memilih --}}
                    <div class="w-44 shrink-0">
                        <select
                            name="status_memilih"
                            onchange="this.form.submit()"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 focus:border-[#0B4CE0] focus:ring-[#0B4CE0]"
                        >
                            <option value="">Semua Status Memilih</option>
                            <option value="sudah" @selected($filters['status_memilih'] === 'sudah')>Sudah memilih</option>
                            <option value="belum" @selected($filters['status_memilih'] === 'belum')>Belum memilih</option>
                        </select>
                    </div>

                    {{-- Reset --}}
                    <div class="shrink-0">
                        <a
                            href="{{ route('admin.pemilih.index') }}"
                            @class([
                                'inline-flex items-center justify-center rounded-xl border px-4 py-2 text-xs font-semibold transition',
                                'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => ! $hasActiveFilters,
                                'border-[#0B4CE0]/30 bg-blue-50 text-[#0B42C1] hover:bg-blue-100' => $hasActiveFilters,
                            ])
                        >
                            Reset
                        </a>
                    </div>
                </div>
            </form>

            {{-- Table --}}
            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-center text-xs">
                    <thead class="bg-[#F4F7FB] text-[11px] font-semibold text-slate-500">
                        <tr>
                            <th class="w-12 rounded-l-lg px-3 py-3 text-center">No.</th>
                            <th class="px-3 py-3 text-center">Nama Lengkap</th>
                            <th class="px-3 py-3 text-center">NIA PBSB</th>
                            <th class="px-3 py-3 text-center">Angkatan</th>
                            <th class="px-3 py-3 text-center">Asal Instansi</th>
                            <th class="rounded-r-lg px-3 py-3 text-center">Status Memilih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($pemilihPage as $index => $pemilih)
                            @php
                                $rowNumber = str_pad((string) ($fromItem + $index), 2, '0', STR_PAD_LEFT);
                                $isSudah = (bool) ($pemilih['sudah_memilih'] ?? false);
                            @endphp
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-3 py-3.5 align-middle text-slate-400">{{ $rowNumber }}</td>
                                <td class="px-3 py-3.5 align-middle">
                                    <p class="font-semibold text-slate-800">{{ $pemilih['nama'] ?? '-' }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 align-middle text-slate-500">{{ $pemilih['nia_pbsb'] ?: '-' }}</td>
                                <td class="whitespace-nowrap px-3 py-3.5 align-middle text-slate-500">{{ $pemilih['angkatan'] ?: '-' }}</td>
                                <td class="px-3 py-3.5 align-middle font-medium text-slate-700">
                                    {{ $pemilih['asal_instansi'] ?: '-' }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 align-middle">
                                    @if ($isSudah)
                                        <span class="inline-flex items-center rounded-md bg-[#EEF8D6] px-2.5 py-1 text-[11px] font-semibold text-[#3A6B00]">
                                            Sudah memilih
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-500">
                                            Belum memilih
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-400">
                                    Tidak ada data pemilih yang sesuai dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination (tengah bawah tabel) --}}
            @if ($pemilihPage->hasPages())
                @php
                    $currentPage = $pemilihPage->currentPage();
                    $lastPage = $pemilihPage->lastPage();

                    if ($lastPage <= 7) {
                        $paginationItems = range(1, $lastPage);
                    } elseif ($currentPage <= 4) {
                        $paginationItems = [1, 2, 3, 4, 5, '...', $lastPage];
                    } elseif ($currentPage >= $lastPage - 3) {
                        $paginationItems = [1, '...', $lastPage - 4, $lastPage - 3, $lastPage - 2, $lastPage - 1, $lastPage];
                    } else {
                        $paginationItems = [1, '...', $currentPage - 1, $currentPage, $currentPage + 1, '...', $lastPage];
                    }
                @endphp

                <div class="mt-5 flex justify-center border-t border-slate-100 pt-4">
                    <nav class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-2 py-1 shadow-2xs" aria-label="Navigasi Halaman Pemilih">
                        @if ($pemilihPage->onFirstPage())
                            <span class="px-2 py-1 text-xs text-slate-300">&lsaquo;</span>
                        @else
                            <a href="{{ $pemilihPage->previousPageUrl() }}" class="rounded-lg px-2 py-1 text-xs text-slate-600 hover:bg-slate-100">&lsaquo;</a>
                        @endif

                        @foreach ($paginationItems as $item)
                            @if ($item === '...')
                                <span class="px-1.5 py-1 text-xs text-slate-400">&hellip;</span>
                            @else
                                <a
                                    href="{{ $pemilihPage->url($item) }}"
                                    @class([
                                        'rounded-lg px-2.5 py-1 text-xs font-semibold transition',
                                        'bg-[#0B4CE0] text-white' => $item === $currentPage,
                                        'text-slate-600 hover:bg-slate-100' => $item !== $currentPage,
                                    ])
                                >
                                    {{ $item }}
                                </a>
                            @endif
                        @endforeach

                        @if ($pemilihPage->hasMorePages())
                            <a href="{{ $pemilihPage->nextPageUrl() }}" class="rounded-lg px-2 py-1 text-xs text-slate-600 hover:bg-slate-100">&rsaquo;</a>
                        @else
                            <span class="px-2 py-1 text-xs text-slate-300">&rsaquo;</span>
                        @endif
                    </nav>
                </div>
            @endif

            {{-- Footer Info --}}
            <div class="mt-3 border-t border-slate-100 pt-3 text-center text-xs text-slate-400">
                <p>
                    @if ($totalFiltered > 0)
                        Menampilkan {{ $fromItem }}&ndash;{{ $toItem }} dari {{ $totalFiltered }} pemilih
                    @else
                        Menampilkan 0 pemilih
                    @endif
                </p>
            </div>
        </section>

        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">
            Data Pemilih &bull; Tidak ada pilihan suara individual yang ditampilkan.
        </p>

        {{-- Modal: Tambah Pemilih --}}
        <div
            x-show="showCreateModal"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            style="display: none;"
        >
            <div @click.outside="showCreateModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-800">Tambah Pemilih</h3>
                    <button type="button" @click="showCreateModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.pemilih.store') }}" class="mt-4 space-y-3 text-xs">
                    @csrf
                    <input type="hidden" name="_form_type" value="create">

                    <div>
                        <label class="block font-semibold text-slate-700">NIA PBSB</label>
                        <input type="text" name="nia_pbsb" value="{{ old('nia_pbsb') }}" required class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700">Nama Lengkap</label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block font-semibold text-slate-700">Angkatan</label>
                            <input type="text" name="angkatan" value="{{ old('angkatan', '2025') }}" required class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Asal Instansi</label>
                            <select name="asal_instansi" required class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                                <option value="">Pilih Perguruan Tinggi / Ma'had Aly</option>
                                @foreach ($regions as $region)
                                    <optgroup label="{{ $region['nama'] }}">
                                        @foreach ($region['instansi'] as $instansi)
                                            <option value="{{ $instansi }}" @selected(old('asal_instansi') === $instansi)>{{ $instansi }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700">Password (Opsional)</label>
                        <input type="text" name="kode_akses" placeholder="Default: CSSMORA2026" class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" @click="showCreateModal = false" class="rounded-xl border border-slate-200 px-4 py-2 font-semibold text-slate-600 hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="rounded-xl bg-[#0B4CE0] px-4 py-2 font-semibold text-white hover:bg-[#083CB5]">
                            Simpan Pemilih
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Detail Pemilih --}}
        <div
            x-show="showDetailModal"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            style="display: none;"
        >
            <div @click.outside="showDetailModal = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" x-if="selectedVoter">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-800">Detail Pemilih</h3>
                    <button type="button" @click="showDetailModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <dl class="mt-4 space-y-2.5 text-xs">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">Nama Lengkap</dt>
                        <dd class="font-semibold text-slate-800" x-text="selectedVoter.nama"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">NIA PBSB</dt>
                        <dd class="font-medium text-slate-700" x-text="selectedVoter.nia_pbsb || '-'"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">Angkatan</dt>
                        <dd class="font-medium text-slate-700" x-text="selectedVoter.angkatan || '-'"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">Asal Instansi</dt>
                        <dd class="text-right font-medium text-slate-700" x-text="selectedVoter.asal_instansi || '-'"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">Region</dt>
                        <dd class="text-right font-medium text-[#0B42C1]" x-text="selectedVoter.region_nama || '-'"></dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-400">Status Memilih</dt>
                        <dd class="font-semibold" x-text="selectedVoter.sudah_memilih ? 'Sudah memilih' : 'Belum memilih'"></dd>
                    </div>
                </dl>

                <div class="mt-5 flex justify-end border-t border-slate-100 pt-4">
                    <button type="button" @click="showDetailModal = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal: Edit Pemilih --}}
        <div
            x-show="showEditModal"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            style="display: none;"
        >
            <div @click.outside="showEditModal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl" x-if="selectedVoter">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-800">Edit Data Pemilih</h3>
                    <button type="button" @click="showEditModal = false" class="text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <form method="POST" :action="editAction" class="mt-4 space-y-3 text-xs">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block font-semibold text-slate-700">NIA PBSB</label>
                        <input type="text" name="nia_pbsb" x-model="selectedVoter.nia_pbsb" required class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700">Nama Lengkap</label>
                        <input type="text" name="nama" x-model="selectedVoter.nama" required class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block font-semibold text-slate-700">Angkatan</label>
                            <input type="text" name="angkatan" x-model="selectedVoter.angkatan" required class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700">Asal Instansi</label>
                            <select name="asal_instansi" x-model="selectedVoter.asal_instansi" required class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                                <option value="">Pilih Perguruan Tinggi / Ma'had Aly</option>
                                @foreach ($regions as $region)
                                    <optgroup label="{{ $region['nama'] }}">
                                        @foreach ($region['instansi'] as $instansi)
                                            <option value="{{ $instansi }}">{{ $instansi }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700">Reset Password (Opsional)</label>
                        <input type="text" name="kode_akses" placeholder="Kosongkan jika tidak diubah" class="mt-1 w-full rounded-xl border-slate-200 text-xs focus:border-[#0B4CE0] focus:ring-[#0B4CE0]">
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 pt-4">
                        <button
                            type="submit"
                            form="delete-voter-form"
                            onclick="return confirm('Yakin ingin menghapus data pemilih ini?')"
                            class="rounded-xl border border-rose-200 px-3.5 py-2 font-semibold text-rose-600 hover:bg-rose-50"
                        >
                            Hapus
                        </button>

                        <div class="flex gap-2">
                            <button type="button" @click="showEditModal = false" class="rounded-xl border border-slate-200 px-4 py-2 font-semibold text-slate-600 hover:bg-slate-50">
                                Batal
                            </button>
                            <button type="submit" class="rounded-xl bg-[#0B4CE0] px-4 py-2 font-semibold text-white hover:bg-[#083CB5]">
                                Simpan Perubahan
                            </button>
                        </div>
                    </div>
                </form>

                <form id="delete-voter-form" method="POST" :action="deleteAction" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>

        {{-- Modal: Preview Ekspor Data --}}
        <div
            x-show="showExportModal"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            style="display: none;"
        >
            <div @click.outside="showExportModal = false" class="flex max-h-[88vh] w-full max-w-5xl flex-col rounded-2xl bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">Preview Ekspor Data Pemilih</h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Total <span class="font-semibold text-slate-700">{{ $exportData->count() }}</span> data pemilih siap diekspor ke format CSV atau Excel.
                        </p>
                    </div>
                    <button type="button" @click="showExportModal = false" class="text-lg leading-none text-slate-400 hover:text-slate-700">&times;</button>
                </div>

                <div class="mt-4 flex-1 overflow-auto rounded-xl border border-slate-300">
                    <table class="min-w-full border-collapse text-center text-xs">
                        <thead style="background-color: #FDE047; color: #071A3E;" class="sticky top-0 bg-[#FDE047] text-[11px] font-bold text-[#071A3E]">
                            <tr>
                                <th class="border border-slate-300 px-3 py-3 text-center">No.</th>
                                <th class="border border-slate-300 px-3 py-3 text-center">Nama Lengkap</th>
                                <th class="border border-slate-300 px-3 py-3 text-center">NIA PBSB</th>
                                <th class="border border-slate-300 px-3 py-3 text-center">Angkatan</th>
                                <th class="border border-slate-300 px-3 py-3 text-center">Asal Instansi</th>
                                <th class="border border-slate-300 px-3 py-3 text-center">Status Memilih</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white text-slate-700">
                            @forelse ($exportData as $idx => $item)
                                <tr class="hover:bg-amber-50/40">
                                    <td class="whitespace-nowrap border border-slate-300 px-3 py-2 text-slate-500">{{ $idx + 1 }}</td>
                                    <td class="whitespace-nowrap border border-slate-300 px-3 py-2 font-semibold text-slate-800">{{ $item['nama'] ?? '-' }}</td>
                                    <td class="whitespace-nowrap border border-slate-300 px-3 py-2">{{ $item['nia_pbsb'] ?: '-' }}</td>
                                    <td class="whitespace-nowrap border border-slate-300 px-3 py-2">{{ $item['angkatan'] ?: '-' }}</td>
                                    <td class="border border-slate-300 px-3 py-2">{{ $item['asal_instansi'] ?: '-' }}</td>
                                    <td class="whitespace-nowrap border border-slate-300 px-3 py-2">
                                        @if ($item['sudah_memilih'] ?? false)
                                            <span class="inline-flex items-center rounded-md bg-[#EEF8D6] px-2 py-0.5 text-[11px] font-semibold text-[#3A6B00]">
                                                Sudah memilih
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-500">
                                                Belum memilih
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="border border-slate-300 px-4 py-8 text-center text-xs text-slate-400">
                                        Tidak ada data pemilih untuk diekspor.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        @click="showExportModal = false"
                        class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50"
                    >
                        Tutup
                    </button>

                    @if ($exportData->isNotEmpty())
                        <a
                            href="{{ route('admin.pemilih.export', array_merge(request()->query(), ['format' => 'csv'])) }}"
                            @click="showExportModal = false"
                            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#071A3E] shadow-2xs transition hover:bg-slate-50"
                        >
                            <svg class="h-3.5 w-3.5 text-[#0B42C1]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>Download CSV</span>
                        </a>

                        <a
                            href="{{ route('admin.pemilih.export', array_merge(request()->query(), ['format' => 'excel'])) }}"
                            @click="showExportModal = false"
                            style="background-color: #15803D; color: #FFFFFF;"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#15803D] px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#166534]"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>Download Excel</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
