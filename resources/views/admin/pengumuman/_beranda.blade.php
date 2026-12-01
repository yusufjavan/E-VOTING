@php
    $zona = 'Asia/Jakarta';
    $hariIni = \Carbon\Carbon::now($zona)->format('Y-m-d');

    $items = collect($pengumuman)
        ->map(
            fn(array $p): array => [
                'id' => $p['id'],
                'judul' => $p['judul'],
                'isi' => $p['isi'],
                'kategori' => $p['kategori'] ?? 'Informasi',
                'tanggal' => \Carbon\Carbon::parse($p['dipublikasikan_pada'])->setTimezone($zona)->format('Y-m-d'),
                'aktif' => (bool) ($p['aktif'] ?? false),
                'update_url' => route('admin.pengumuman.update', $p['id']),
                'delete_url' => route('admin.pengumuman.destroy', $p['id']),
            ],
        )
        ->values()
        ->all();

    $formKosong = [
        'id' => '',
        'judul' => '',
        'isi' => '',
        'kategori' => 'Informasi',
        'tanggal' => $hariIni,
        'aktif' => true,
    ];

    // Setelah gagal validasi, buka kembali dialog dengan isian sebelumnya.
    $errorForm = $errors->hasAny(['judul', 'isi', 'kategori', 'tanggal', 'aktif']);
    $modeAwal = $errorForm && old('_mode') === 'edit' && old('_edit_id') ? 'edit' : 'create';
    $formAwal = $errorForm
        ? [
            'id' => (string) old('_edit_id', ''),
            'judul' => old('judul', ''),
            'isi' => old('isi', ''),
            'kategori' => old('kategori', 'Informasi'),
            'tanggal' => old('tanggal', $hariIni),
            'aktif' => (bool) old('aktif', true),
        ]
        : $formKosong;
    $aksiAwal =
        $modeAwal === 'edit' ? route('admin.pengumuman.update', old('_edit_id')) : route('admin.pengumuman.store');

    $config = [
        'items' => $items,
        'storeUrl' => route('admin.pengumuman.store'),
        'blank' => $formKosong,
        'mode' => $modeAwal,
        'action' => $aksiAwal,
        'form' => $formAwal,
    ];

    $tampilBanner = (bool) old('tampilkan_banner', $pengaturan['tampilkan_banner'] ?? true);

    $inputKelas = fn(
        string $nama,
    ): string => 'mt-1.5 block w-full rounded-lg border bg-white px-3 py-2.5 text-xs text-slate-800 transition focus:border-[#0B4CE0] focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/30 ' .
        ($errors->has($nama) ? 'border-rose-300' : 'border-slate-200');
@endphp

<div class="space-y-5" x-data="{
    ...@js($config),
    showForm: @js($errorForm),
    showHapus: false,
    hapusJudul: '',
    hapusUrl: '',
    openCreate() {
        this.mode = 'create';
        this.action = this.storeUrl;
        this.form = { ...this.blank };
        this.showForm = true;
    },
    openEdit(i) {
        const p = this.items[i];
        this.mode = 'edit';
        this.action = p.update_url;
        this.form = { id: p.id, judul: p.judul, isi: p.isi, kategori: p.kategori, tanggal: p.tanggal, aktif: p.aktif };
        this.showForm = true;
    },
    openHapus(i) {
        this.hapusJudul = this.items[i].judul;
        this.hapusUrl = this.items[i].delete_url;
        this.showHapus = true;
    }
}" @keydown.escape.window="showForm = false; showHapus = false">

    {{-- Pengumuman terbaru --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Pengumuman terbaru</h3>
                <p class="mt-1.5 text-xs text-slate-500">Kelola pengumuman yang tampil pada halaman beranda.</p>
            </div>

            <button type="button" @click="openCreate()"
                class="rounded-lg bg-[#0B4CE0] px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-[#083CB5] focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/40"
                style="background-color: #0B4CE0;">
                + Tambah informasi
            </button>
        </div>

        <div class="mt-5 overflow-x-auto">
            <div style="min-width: 640px;">
                <div class="grid gap-4 pb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-500"
                    style="grid-template-columns: minmax(0, 1fr) 100px 120px 110px;">
                    <span>Judul informasi</span>
                    <span>Tanggal</span>
                    <span>Status</span>
                    <span>Aksi</span>
                </div>

                @forelse ($pengumuman as $i => $p)
                    @php $aktif = (bool) ($p['aktif'] ?? false); @endphp
                    <div class="grid items-center gap-4 border-t border-slate-100 py-3.5"
                        style="grid-template-columns: minmax(0, 1fr) 100px 120px 110px;">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-semibold text-slate-900">{{ $p['judul'] }}</p>
                            <p class="mt-1 text-[10px] text-slate-500">
                                {{ $p['kategori'] ?? 'Informasi' }} &middot;
                                {{ $aktif ? 'Ditampilkan pada Pengumuman Terbaru' : 'Tidak tampil di beranda' }}
                            </p>
                        </div>

                        <p class="text-[11px] text-slate-600">
                            {{ \Carbon\Carbon::parse($p['dipublikasikan_pada'])->setTimezone($zona)->locale('id')->translatedFormat('d M Y') }}
                        </p>

                        <div>
                            <span class="inline-block rounded-md px-3 py-1 text-[10px] font-semibold"
                                style="{{ $aktif ? 'background: #A3E635; color: #071A3E;' : 'background: #E2E8F0; color: #475569;' }}">
                                {{ $aktif ? 'Ditampilkan' : 'Disembunyikan' }}
                            </span>
                        </div>

                        <div class="flex items-center gap-4 text-[11px] font-semibold">
                            <button type="button" @click="openEdit({{ $i }})"
                                class="text-[#0B4CE0] hover:underline">Edit</button>
                            <button type="button" @click="openHapus({{ $i }})"
                                class="text-slate-700 hover:text-rose-600 hover:underline">Hapus</button>
                        </div>
                    </div>
                @empty
                    <div
                        class="rounded-xl border border-dashed border-slate-300 px-6 py-10 text-center text-xs text-slate-400">
                        Belum ada informasi. Klik "Tambah informasi" untuk membuat yang pertama.
                    </div>
                @endforelse
            </div>
        </div>

        <p class="mt-3 border-t border-slate-100 pt-3 text-[11px] text-slate-500">
            {{ $jumlahTampil }} informasi ditampilkan di beranda (maksimal {{ $maksTampil }}). Gunakan Edit untuk
            memperbarui judul dan isi.
        </p>
    </section>

    {{-- Banner informasi --}}
    <form method="POST" action="{{ route('admin.pengumuman.banner') }}" x-data="{ tampil: @js($tampilBanner) }" class="space-y-4">
        @csrf
        @method('PUT')

        <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Banner informasi</h3>
                    <p class="mt-1.5 text-xs text-slate-500">Pesan ajakan yang tampil di samping pengumuman.</p>
                </div>

                <label class="cursor-pointer" title="Klik untuk menampilkan atau menyembunyikan banner">
                    <input type="hidden" name="tampilkan_banner" value="0">
                    <input type="checkbox" name="tampilkan_banner" value="1" x-model="tampil" class="sr-only"
                        role="switch">
                    <span class="inline-block rounded-md px-4 py-1.5 text-[11px] font-semibold"
                        :style="tampil ? 'background: #A3E635; color: #071A3E;' : 'background: #E2E8F0; color: #475569;'"
                        x-text="tampil ? 'Ditampilkan' : 'Disembunyikan'">
                        {{ $tampilBanner ? 'Ditampilkan' : 'Disembunyikan' }}
                    </span>
                </label>
            </div>

            <div class="mt-4 space-y-4">
                <div>
                    <label for="judul_cta" class="text-[11px] font-medium text-slate-700">Judul banner</label>
                    <input id="judul_cta" name="judul_cta" type="text" maxlength="80"
                        value="{{ old('judul_cta', $pengaturan['judul_cta'] ?? '') }}"
                        class="{{ $inputKelas('judul_cta') }}">
                    @error('judul_cta')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="deskripsi_cta" class="text-[11px] font-medium text-slate-700">Deskripsi banner</label>
                    <input id="deskripsi_cta" name="deskripsi_cta" type="text" maxlength="200"
                        value="{{ old('deskripsi_cta', $pengaturan['deskripsi_cta'] ?? '') }}"
                        class="{{ $inputKelas('deskripsi_cta') }}">
                    @error('deskripsi_cta')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-[11px] text-slate-500">Perubahan akan diterapkan setelah disimpan.</p>
            <div class="flex gap-2">
                <a href="{{ route('admin.pengumuman.index') }}"
                    class="rounded-lg border border-slate-200 bg-white px-6 py-2.5 text-xs font-semibold text-[#0B4CE0] transition hover:bg-slate-50">Batal</a>
                <button type="submit"
                    class="rounded-lg bg-[#0B4CE0] px-6 py-2.5 text-xs font-semibold text-white transition hover:bg-[#083CB5]"
                    style="background-color: #0B4CE0;">Simpan perubahan</button>
            </div>
        </div>
    </form>

    {{-- Dialog: tambah / edit informasi --}}
    <div x-show="showForm" x-transition.opacity style="display: none;"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" role="dialog"
        aria-modal="true" aria-labelledby="judul-form">
        <div @click.outside="showForm = false" class="w-full rounded-2xl bg-white p-6 shadow-xl"
            style="max-width: 560px; max-height: 94vh; overflow-y: auto;">
            <h4 id="judul-form" class="text-base font-semibold text-slate-900"
                x-text="mode === 'edit' ? 'Edit informasi' : 'Tambah informasi'"></h4>

            <form method="POST" :action="action" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="_method" value="PUT" :disabled="mode !== 'edit'">
                <input type="hidden" name="_mode" :value="mode">
                <input type="hidden" name="_edit_id" :value="form.id">

                <div>
                    <label for="judul" class="text-[11px] font-medium text-slate-700">Judul informasi</label>
                    <input id="judul" name="judul" type="text" maxlength="120" x-model="form.judul"
                        class="{{ $inputKelas('judul') }}">
                    @error('judul')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="kategori" class="text-[11px] font-medium text-slate-700">Kategori</label>
                        <select id="kategori" name="kategori" x-model="form.kategori"
                            class="{{ $inputKelas('kategori') }}">
                            @foreach ($kategori as $k)
                                <option value="{{ $k }}">{{ $k }}</option>
                            @endforeach
                        </select>
                        @error('kategori')
                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tanggal" class="text-[11px] font-medium text-slate-700">Tanggal</label>
                        <input id="tanggal" name="tanggal" type="date" x-model="form.tanggal"
                            class="{{ $inputKelas('tanggal') }}">
                        @error('tanggal')
                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="isi" class="text-[11px] font-medium text-slate-700">Isi informasi</label>
                        <span class="text-[10px] text-slate-400" x-text="form.isi.length + '/500'"></span>
                    </div>
                    <textarea id="isi" name="isi" rows="4" maxlength="500" x-model="form.isi"
                        class="{{ $inputKelas('isi') }} resize-none"></textarea>
                    @error('isi')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="flex items-center gap-2 text-xs text-slate-700">
                        <input type="hidden" name="aktif" value="0">
                        <input type="checkbox" name="aktif" value="1" x-model="form.aktif"
                            class="rounded border-slate-300 text-[#0B4CE0] focus:ring-[#0B4CE0]">
                        <span>Tampilkan di beranda (maksimal {{ $maksTampil }} informasi)</span>
                    </label>
                    @error('aktif')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="showForm = false"
                        class="rounded-lg border border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                    <button type="submit"
                        class="rounded-lg bg-[#0B4CE0] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#083CB5]"
                        style="background-color: #0B4CE0;">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Dialog: konfirmasi hapus --}}
    <div x-show="showHapus" x-transition.opacity style="display: none;"
        class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" role="dialog"
        aria-modal="true" aria-labelledby="judul-hapus">
        <div @click.outside="showHapus = false" class="w-full rounded-2xl bg-white p-6 shadow-xl"
            style="max-width: 420px;">
            <h4 id="judul-hapus" class="text-base font-semibold text-slate-900">Hapus informasi?</h4>
            <p class="mt-2 text-xs leading-relaxed text-slate-600">
                &ldquo;<span class="font-semibold" x-text="hapusJudul"></span>&rdquo; akan dihapus permanen dan tidak
                tampil lagi di beranda. Untuk menyembunyikan sementara, gunakan Edit lalu matikan "Tampilkan di
                beranda".
            </p>

            <form method="POST" :action="hapusUrl" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="showHapus = false"
                    class="rounded-lg border border-slate-200 px-5 py-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit"
                    class="rounded-lg bg-rose-600 px-5 py-2.5 text-xs font-semibold text-white hover:bg-rose-700">Hapus</button>
            </form>
        </div>
    </div>
</div>
