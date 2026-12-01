@php
    $items = collect($kandidat)
        ->map(
            fn(array $k): array => [
                'id' => $k['id'],
                'nomor_label' => str_pad((string) $k['nomor_urut'], 2, '0', STR_PAD_LEFT),
                'nomor_urut' => (int) $k['nomor_urut'],
                'nama' => $k['nama'],
                'foto_url' => $k['foto_url'] ?? null,
                'foto_nama' => !empty($k['foto_path']) ? basename($k['foto_path']) : null,
                'visi' => $k['visi'],
                'misi' => array_values($k['misi'] ?? []),
                'program_unggulan' => array_values($k['program_unggulan'] ?? []),
                'status' => $k['status'] ?? 'draft',
                'update_url' => route('admin.kandidat.update', $k['id']),
            ],
        )
        ->values()
        ->all();

    $formKosong = [
        'id' => '',
        'nomor_urut' => $nomorBerikutnya,
        'nama' => '',
        'visi' => '',
        'misi' => '',
        'program_unggulan' => '',
        'status' => 'draft',
        'foto_url' => null,
        'foto_nama' => null,
    ];

    // Setelah gagal validasi, isi ulang formulir dari input sebelumnya.
    $modeAwal = old('_form_type', 'create') === 'edit' && old('_edit_id') ? 'edit' : 'create';
    $formAwal =
        $errors->any() && !$terkunci
            ? [
                'id' => (string) old('_edit_id', ''),
                'nomor_urut' => old('nomor_urut', $nomorBerikutnya),
                'nama' => old('nama', ''),
                'visi' => old('visi', ''),
                'misi' => old('misi', ''),
                'program_unggulan' => old('program_unggulan', ''),
                'status' => old('status', 'draft'),
                'foto_url' => null,
                'foto_nama' => null,
            ]
            : $formKosong;

    $aksiAwal = $modeAwal === 'edit' ? route('admin.kandidat.update', old('_edit_id')) : route('admin.kandidat.store');

    $config = [
        'items' => $items,
        'terkunci' => $terkunci,
        'storeUrl' => route('admin.kandidat.store'),
        'blank' => $formKosong,
        'mode' => $modeAwal,
        'action' => $aksiAwal,
        'form' => $formAwal,
    ];

    $bukaForm = $errors->any() && !$terkunci;
@endphp

<x-layouts.admin title="Manajemen Kandidat" heading="Manajemen Kandidat">
    <div class="space-y-5" x-data="{
        ...@js($config),
        detail: null,
        showDetail: false,
        showForm: @js($bukaForm),
        openDetail(i) {
            this.detail = this.items[i];
            this.showDetail = true;
        },
        openCreate() {
            if (this.terkunci) { return; }
            this.mode = 'create';
            this.action = this.storeUrl;
            this.form = { ...this.blank };
            this.showForm = true;
        },
        openEdit(i) {
            const k = this.items[i];
            this.mode = 'edit';
            this.action = k.update_url;
            this.form = {
                id: k.id,
                nomor_urut: k.nomor_urut,
                nama: k.nama,
                visi: k.visi,
                misi: k.misi.join('\n'),
                program_unggulan: k.program_unggulan.join('\n'),
                status: k.status,
                foto_url: k.foto_url,
                foto_nama: k.foto_nama
            };
            this.showForm = true;
        }
    }" @keydown.escape.window="showDetail = false; showForm = false">
        {{-- Flash Messages --}}
        @if (session('status'))
            <div
                class="flex items-center justify-between rounded-xl border border-[#DCECB8] bg-[#F1F9DF] px-4 py-3 text-xs font-medium text-[#071A3E]">
                <span>{{ session('status') }}</span>
                <button type="button" onclick="this.parentElement.remove()"
                    class="text-slate-500 hover:text-slate-800">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div
                class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()"
                    class="text-rose-500 hover:text-rose-800">&times;</button>
            </div>
        @endif

        {{-- 1. Hero Banner --}}
        <section
            class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#071A42] via-[#0B358C] to-[#0E46B8] px-6 py-6 text-white shadow-sm sm:px-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-1/2 opacity-20"
                style="background-image: linear-gradient(to right, rgba(255,255,255,0.22) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.22) 1px, transparent 1px); background-size: 28px 28px;">
            </div>

            <div class="relative">
                <h2 class="text-2xl font-bold tracking-tight text-white">Manajemen Kandidat</h2>
                <p class="mt-1.5 text-[13px] text-blue-100/90">
                    Kelola kandidat yang mengikuti pemilihan CSSMoRA.
                </p>
            </div>
        </section>

        {{-- 2. Stat Cards --}}
        <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Total Kandidat</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">{{ $statistik['total'] }}</p>
                <p class="mt-3 text-xs text-slate-500">Kandidat terdaftar</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Dipublikasikan</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">{{ $statistik['dipublikasikan'] }}</p>
                <p class="mt-3 text-xs text-slate-500">Terlihat oleh pemilih</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs">
                <p class="text-[13px] font-medium text-slate-600">Draft</p>
                <p class="mt-3 text-3xl font-bold tracking-tight text-[#0B42C1]">{{ $statistik['draft'] }}</p>
                <p class="mt-3 text-xs text-slate-500">Belum dipublikasikan</p>
            </div>
        </section>

        {{-- 3. Action --}}
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" @click="openCreate()" @disabled($terkunci) @class([
                'inline-flex items-center gap-2 rounded-xl bg-[#0B4CE0] px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/40',
                'hover:bg-[#083CB5]' => !$terkunci,
                'cursor-not-allowed opacity-60' => $terkunci,
            ])>
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah kandidat</span>
            </button>

            @if ($terkunci)
                <span class="text-[11px] text-slate-600">Terkunci selama pemilihan berlangsung</span>
            @endif
        </div>

        {{-- 4. Kartu Kandidat --}}
        <section class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            @forelse ($kandidat as $i => $k)
                @php
                    $nomor = str_pad((string) $k['nomor_urut'], 2, '0', STR_PAD_LEFT);
                    $dipublikasikan = ($k['status'] ?? 'draft') === 'dipublikasikan';
                @endphp

                <article class="flex flex-col rounded-2xl border border-slate-200/80 bg-white p-5 shadow-2xs sm:p-6">
                    <div class="flex items-center justify-between">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-[#0B42C1]">Kandidat
                            {{ $nomor }}</p>

                        @if ($dipublikasikan)
                            <span
                                class="rounded-md bg-[#A3E635] px-3 py-1 text-[11px] font-semibold text-[#071A3E]">Dipublikasikan</span>
                        @else
                            <span
                                class="rounded-md bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-500">Draft</span>
                        @endif
                    </div>

                    <div class="mx-auto mt-4 aspect-[3/4] w-full max-w-[260px] overflow-hidden rounded-xl border border-slate-200/70 bg-slate-50 shadow-2xs">
                        @if (!empty($k['foto_url']))
                            <img src="{{ $k['foto_url'] }}" alt="Foto {{ $k['nama'] }}"
                                class="h-full w-full object-contain">
                        @else
                            <div
                                class="flex h-full w-full items-center justify-center bg-gradient-to-br from-blue-50 to-blue-100">
                                <svg class="h-12 w-12 text-blue-300" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </div>
                        @endif
                    </div>

                    <div class="mt-6">
                        <h3 class="text-lg font-bold text-slate-900">{{ $k['nama'] }}</h3>
                        <p class="mt-0.5 text-[11px] text-slate-500">Calon Ketua</p>
                    </div>

                    <div class="mt-5">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-[#0B42C1]">Visi</p>
                        <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $k['visi'] }}</p>
                    </div>

                    <div class="mt-4">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-[#0B42C1]">Misi</p>
                        <ol class="mt-1 list-inside list-decimal space-y-0.5 text-xs leading-relaxed text-slate-600">
                            @foreach ($k['misi'] as $misi)
                                <li>{{ $misi }}</li>
                            @endforeach
                        </ol>
                    </div>

                    <div class="mt-auto flex flex-wrap items-center gap-2.5 pt-6">
                        <button type="button" @click="openDetail({{ $i }})"
                            class="rounded-xl bg-[#0B4CE0] px-6 py-2.5 text-xs font-semibold text-white transition hover:bg-[#083CB5]">
                            Detail {{ $nomor }}
                        </button>

                        <button type="button" @click="openEdit({{ $i }})"
                            class="rounded-xl border border-slate-200 bg-white px-6 py-2.5 text-xs font-semibold text-[#0B42C1] transition hover:bg-slate-50">
                            Edit
                        </button>

                        <form method="POST" action="{{ route('admin.kandidat.destroy', $k['id']) }}"
                            onsubmit="return confirm('Yakin ingin menghapus kandidat ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" @disabled($terkunci) @class([
                                'rounded-xl border border-slate-200 bg-white px-6 py-2.5 text-xs font-semibold text-[#0B42C1] transition',
                                'hover:bg-slate-50' => !$terkunci,
                                'cursor-not-allowed opacity-50' => $terkunci,
                            ])>
                                Hapus
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div
                    class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-xs text-slate-400 lg:col-span-2">
                    Belum ada kandidat. Klik &ldquo;Tambah kandidat&rdquo; untuk membuat kandidat pertama.
                </div>
            @endforelse
        </section>

        <p class="text-[10px] font-medium uppercase tracking-wider text-slate-400">
            Data kandidat terhubung ke database pemilihan.
        </p>

        {{-- Dialog: Detail Kandidat --}}
        <div x-show="showDetail" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" style="display: none;">
            <div @click.outside="showDetail = false"
                class="max-h-[92vh] w-full max-w-[380px] overflow-y-auto rounded-3xl bg-white p-6 shadow-xl">
                <template x-if="detail">
                    <div>
                        <div
                            class="flex items-center justify-between rounded-xl bg-gradient-to-r from-[#071A42] to-[#0E46B8] px-4 py-2.5 text-[11px] font-semibold text-white">
                            <span>CSSMoRA / ADMIN</span>
                            <button type="button" @click="showDetail = false" class="hover:text-blue-200">Tutup
                                &times;</button>
                        </div>

                        <h3 class="mt-5 text-xl font-bold text-slate-900" x-text="'Kandidat ' + detail.nomor_label">
                        </h3>
                        <p class="mt-3 text-[11px] text-slate-500">Profil kandidat &bull; data ilustratif.</p>

                        <div class="mx-auto mt-4 aspect-[3/4] w-full max-w-[260px] overflow-hidden rounded-xl border border-slate-200/70 bg-slate-50">
                            <template x-if="detail.foto_url">
                                <img :src="detail.foto_url" :alt="'Foto ' + detail.nama"
                                    class="h-full w-full object-contain">
                            </template>
                            <template x-if="! detail.foto_url">
                                <div
                                    class="flex h-full w-full items-center justify-center bg-gradient-to-br from-blue-50 to-blue-100">
                                    <svg class="h-12 w-12 text-blue-300" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                    </svg>
                                </div>
                            </template>
                        </div>

                        <p class="mt-5 text-base font-bold text-[#0B42C1]" x-text="detail.nama"></p>

                        <div class="mt-3 space-y-3">
                            <div class="rounded-xl border border-slate-200 px-4 py-3">
                                <p class="text-[11px] font-semibold text-slate-800">Visi</p>
                                <p class="mt-2 text-xs leading-relaxed text-slate-500" x-text="detail.visi"></p>
                            </div>

                            <div class="rounded-xl border border-slate-200 px-4 py-3">
                                <p class="text-[11px] font-semibold text-slate-800">Misi</p>
                                <ol
                                    class="mt-2 list-inside list-decimal space-y-0.5 text-xs leading-relaxed text-slate-500">
                                    <template x-for="m in detail.misi" :key="m">
                                        <li x-text="m"></li>
                                    </template>
                                </ol>
                            </div>

                            <div class="rounded-xl border border-slate-200 px-4 py-3">
                                <p class="text-[11px] font-semibold text-slate-800">Program kerja</p>
                                <ul class="mt-2 space-y-0.5 text-xs leading-relaxed text-slate-500">
                                    <template x-for="p in detail.program_unggulan" :key="p">
                                        <li x-text="p"></li>
                                    </template>
                                </ul>
                            </div>
                        </div>

                        <div class="mt-4 flex justify-end">
                            <button type="button" @click="showDetail = false"
                                class="rounded-xl border border-slate-200 bg-white px-8 py-2.5 text-xs font-semibold text-[#0B42C1] hover:bg-slate-50">
                                Batal
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Dialog: Formulir Kandidat (tambah / edit / hanya-baca) --}}
        <div x-show="showForm" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" style="display: none;">
            <div @click.outside="showForm = false"
                class="max-h-[92vh] w-full max-w-[380px] overflow-y-auto rounded-3xl bg-white p-6 shadow-xl">
                <div
                    class="flex items-center justify-between rounded-xl bg-gradient-to-r from-[#071A42] to-[#0E46B8] px-4 py-2.5 text-[11px] font-semibold text-white">
                    <span>CSSMoRA / ADMIN</span>
                    <button type="button" @click="showForm = false" class="hover:text-blue-200">Tutup
                        &times;</button>
                </div>

                <h3 class="mt-5 text-xl font-bold text-slate-900">Formulir kandidat</h3>
                <p class="mt-3 text-[11px] text-slate-500">Pratinjau struktur data calon Ketua.</p>

                <div x-show="terkunci"
                    class="mt-4 rounded-xl border border-[#DCECB8] bg-[#F1F9DF] px-3.5 py-3 text-[11px] leading-relaxed text-slate-700"
                    style="display: none;">
                    Mode hanya-baca. Data kandidat terkunci selama pemungutan suara berlangsung.
                </div>

                @if ($errors->any())
                    <div
                        class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-[11px] text-rose-700">
                        <ul class="list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" :action="action" enctype="multipart/form-data"
                    class="mt-4 space-y-3 text-xs">
                    @csrf
                    <template x-if="mode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>
                    <input type="hidden" name="_form_type" :value="mode">
                    <input type="hidden" name="_edit_id" :value="form.id">

                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <label for="kandidat-nomor" class="block text-[11px] font-semibold text-slate-800">Nomor
                            urut</label>
                        <input id="kandidat-nomor" type="number" name="nomor_urut" min="1" max="99"
                            x-model="form.nomor_urut" :readonly="terkunci" required
                            class="mt-2 w-full border-0 p-0 text-xs text-slate-600 focus:ring-0">
                    </div>

                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <label for="kandidat-nama" class="block text-[11px] font-semibold text-slate-800">Nama calon
                            ketua</label>
                        <input id="kandidat-nama" type="text" name="nama" maxlength="120" x-model="form.nama"
                            :readonly="terkunci" required
                            class="mt-2 w-full border-0 p-0 text-xs text-slate-600 focus:ring-0">
                    </div>

                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <label for="kandidat-foto" class="block text-[11px] font-semibold text-slate-800">Foto
                            kandidat</label>
                        <p x-show="terkunci" class="mt-2 text-xs text-slate-600"
                            x-text="form.foto_nama || (form.foto_url ? 'Foto tersimpan' : 'Belum ada foto')"></p>
                        <div x-show="! terkunci" class="mt-2">
                            <p x-show="mode === 'edit' && form.foto_nama" class="mb-1.5 text-[11px] text-slate-500"
                                x-text="'Foto saat ini: ' + form.foto_nama"></p>
                            <input id="kandidat-foto" type="file" name="foto"
                                accept="image/png,image/jpeg,image/webp"
                                class="block w-full text-[11px] text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-[11px] file:font-semibold file:text-[#0B42C1]">
                            <p class="mt-1 text-[10px] text-slate-400">JPG, PNG, atau WebP, maksimal 2 MB.</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <label for="kandidat-visi" class="block text-[11px] font-semibold text-slate-800">Visi</label>
                        <textarea id="kandidat-visi" name="visi" rows="2" maxlength="500" x-model="form.visi"
                            :readonly="terkunci" required class="mt-2 w-full resize-none border-0 p-0 text-xs text-slate-600 focus:ring-0"></textarea>
                    </div>

                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <label for="kandidat-misi" class="block text-[11px] font-semibold text-slate-800">Misi</label>
                        <textarea id="kandidat-misi" name="misi" rows="4" x-model="form.misi" :readonly="terkunci" required
                            placeholder="Satu misi per baris"
                            class="mt-2 w-full resize-none border-0 p-0 text-xs text-slate-600 placeholder:text-slate-300 focus:ring-0"></textarea>
                    </div>

                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <label for="kandidat-program" class="block text-[11px] font-semibold text-slate-800">Program
                            unggulan</label>
                        <textarea id="kandidat-program" name="program_unggulan" rows="3" x-model="form.program_unggulan"
                            :readonly="terkunci" required placeholder="Satu program per baris"
                            class="mt-2 w-full resize-none border-0 p-0 text-xs text-slate-600 placeholder:text-slate-300 focus:ring-0"></textarea>
                    </div>

                    <div class="rounded-xl border border-slate-200 px-4 py-3">
                        <label for="kandidat-status" class="block text-[11px] font-semibold text-slate-800">Status
                            publikasi</label>
                        <select id="kandidat-status" name="status" x-model="form.status" :disabled="terkunci"
                            class="mt-2 w-full border-0 p-0 text-xs text-slate-600 focus:ring-0">
                            <option value="draft">Draft</option>
                            <option value="dipublikasikan">Dipublikasikan</option>
                        </select>
                        <p x-show="terkunci" class="mt-1 text-[10px] text-slate-400" style="display: none;">Terkunci
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="showForm = false"
                            class="rounded-xl border border-slate-200 bg-white px-8 py-2.5 text-xs font-semibold text-[#0B42C1] hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" x-show="! terkunci"
                            class="rounded-xl bg-[#0B4CE0] px-6 py-2.5 text-xs font-semibold text-white hover:bg-[#083CB5]">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
