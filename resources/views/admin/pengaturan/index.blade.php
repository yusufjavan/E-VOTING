@php
    use App\Services\PengaturanPemilihanService as Aturan;

    $f = $p['form'];
    $terkunci = $p['terkunci'];
    $status = $p['status'];

    $langkah = [
        1 => ['judul' => 'Belum Dimulai', 'keterangan' => 'Persiapan dan validasi data'],
        2 => ['judul' => 'Sedang Berlangsung', 'keterangan' => 'Pemungutan suara aktif'],
        3 => ['judul' => 'Selesai', 'keterangan' => 'Verifikasi dan publikasi hasil'],
    ];

    $wib = fn($tgl): string => $tgl->locale('id')->translatedFormat('d M Y, H.i') . ' WIB';

    $inputKelas = fn(
        string $nama,
    ): string => 'mt-1 block w-full rounded-lg border px-3 py-2 text-xs transition focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/30 ' .
        ($errors->has($nama) ? 'border-rose-300 ' : 'border-slate-200 ') .
        ($terkunci
            ? 'cursor-not-allowed bg-[#EEF2FA] text-slate-500'
            : 'bg-[#F3F6FC] text-slate-800 hover:border-slate-300 focus:border-[#0B4CE0]');

    // Indikator status berwarna sesuai palet. Kelas ditulis utuh agar terbaca Tailwind.
    $tema = match ($status) {
        'berlangsung' => [
            'lencana' => 'border-[#CFE79A] bg-[#E9F7C8] text-[#2F5200]',
            'titik' => 'bg-[#7CC400] animate-pulse',
            'banner' => 'border-l-[#9FE800] bg-[#F4FBE4] text-[#2F5200]',
            'pesan' => 'Pemungutan suara sedang berlangsung. Pengaturan terkunci.',
        ],
        'selesai' => [
            'lencana' => 'border-[#071A42] bg-[#071A42] text-white',
            'titik' => 'bg-[#9FE800]',
            'banner' => 'border-l-[#071A42] bg-slate-100 text-[#071A42]',
            'pesan' => 'Pemungutan suara telah ditutup. Pengaturan terkunci permanen.',
        ],
        default => [
            'lencana' => 'border-[#C9DAFF] bg-[#EAF1FF] text-[#0B4CE0]',
            'titik' => 'bg-[#0B4CE0]',
            'banner' => 'border-l-[#0B4CE0] bg-[#F1F6FF] text-[#0B3A9E]',
            'pesan' => 'Pengaturan inti hanya dapat diubah sebelum pemilihan dimulai.',
        ],
    };

    $bukaTutup = $errors->has('konfirmasi') || $errors->has('alasan');
    $bukaMulai = $errors->has('konfirmasi_mulai');
@endphp

<x-layouts.admin title="Pengaturan Pemilihan" heading="Pengaturan Pemilihan">
    <div class="space-y-5" x-data="{ showMulai: @js($bukaMulai), showTutup: @js($bukaTutup), kataTutup: '' }" @keydown.escape.window="showMulai = false; showTutup = false">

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
                <h2 class="text-2xl font-bold tracking-tight text-white">Pengaturan Pemilihan</h2>
                <p class="mt-1.5 text-[13px] text-blue-100/90">
                    Atur jadwal dan konfigurasi pelaksanaan pemungutan suara.
                </p>
            </div>
        </section>

        {{-- 2. Stepper status --}}
        <ol class="grid gap-3 sm:grid-cols-3" aria-label="Tahapan pemilihan">
            @foreach ($langkah as $no => $l)
                @php
                    $aktif = $p['langkah'] === $no;
                    $lewat = $p['langkah'] > $no;
                @endphp
                <li @class([
                    'rounded-xl border px-4 py-3.5 transition',
                    'border-2 border-[#0B4CE0] bg-[#E9F7C8]' => $aktif,
                    'border-slate-200 bg-white' => !$aktif,
                ]) @if ($aktif) aria-current="step" @endif>
                    <p @class([
                        'flex items-center gap-1.5 text-[13px] font-semibold',
                        'text-[#0B4CE0]' => $aktif,
                        'text-slate-700' => $lewat,
                        'text-slate-500' => !$aktif && !$lewat,
                    ])>
                        @if ($lewat)
                            <svg class="h-3.5 w-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            </svg>
                        @else
                            <span>{{ str_pad((string) $no, 2, '0', STR_PAD_LEFT) }}</span>
                        @endif
                        <span>{{ $l['judul'] }}</span>
                    </p>
                    <p class="mt-1.5 text-[11px] text-slate-500">{{ $l['keterangan'] }}</p>
                </li>
            @endforeach
        </ol>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
            {{-- 3. Informasi pemilihan --}}
            <section class="rounded-2xl border border-slate-200/70 bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900">Informasi pemilihan</h3>
                    <span
                        class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-[11px] font-semibold {{ $tema['lencana'] }}">
                        <span class="h-2 w-2 rounded-full {{ $tema['titik'] }}" aria-hidden="true"></span>
                        {{ $p['labelStatus'] }}
                    </span>
                </div>

                <p class="mt-3 rounded-lg border-l-4 px-3 py-2 text-[11px] font-medium {{ $tema['banner'] }}">
                    {{ $tema['pesan'] }}
                </p>

                <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="mt-4" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="grid gap-x-4 gap-y-3 md:grid-cols-2">
                        {{-- Baris 1: nama & periode --}}
                        <div>
                            <label for="nama_pemilihan" class="text-[11px] font-medium text-slate-700">Nama
                                pemilihan</label>
                            <input id="nama_pemilihan" name="nama_pemilihan" type="text" maxlength="120"
                                value="{{ old('nama_pemilihan', $f['nama_pemilihan']) }}" @disabled($terkunci)
                                class="{{ $inputKelas('nama_pemilihan') }}">
                            @error('nama_pemilihan')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="periode_pemilihan" class="text-[11px] font-medium text-slate-700">Periode
                                pemilihan</label>
                            <input id="periode_pemilihan" name="periode_pemilihan" type="text" maxlength="20"
                                placeholder="2025–2026" value="{{ old('periode_pemilihan', $f['periode_pemilihan']) }}"
                                @disabled($terkunci) class="{{ $inputKelas('periode_pemilihan') }}">
                            @error('periode_pemilihan')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Baris 2: deskripsi selebar penuh --}}
                        <div class="md:col-span-2">
                            <label for="deskripsi_pemilihan" class="text-[11px] font-medium text-slate-700">Deskripsi
                                pemilihan</label>
                            <textarea id="deskripsi_pemilihan" name="deskripsi_pemilihan" rows="2" maxlength="300"
                                @disabled($terkunci) class="{{ $inputKelas('deskripsi_pemilihan') }} resize-none">{{ old('deskripsi_pemilihan', $f['deskripsi_pemilihan']) }}</textarea>
                            @error('deskripsi_pemilihan')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Baris 3: jadwal mulai (kiri) & selesai (kanan) --}}
                        <div class="grid grid-cols-[1fr_7.5rem] gap-3">
                            <div>
                                <label for="tanggal_mulai" class="text-[11px] font-medium text-slate-700">Tanggal
                                    mulai</label>
                                <input id="tanggal_mulai" name="tanggal_mulai" type="date"
                                    value="{{ old('tanggal_mulai', $f['tanggal_mulai']) }}"
                                    @disabled($terkunci) class="{{ $inputKelas('tanggal_mulai') }}">
                                @error('tanggal_mulai')
                                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="waktu_mulai" class="text-[11px] font-medium text-slate-700">Waktu
                                    (WIB)</label>
                                <input id="waktu_mulai" name="waktu_mulai" type="time"
                                    value="{{ old('waktu_mulai', $f['waktu_mulai']) }}" @disabled($terkunci)
                                    class="{{ $inputKelas('waktu_mulai') }}">
                                @error('waktu_mulai')
                                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-[1fr_7.5rem] gap-3">
                            <div>
                                <label for="tanggal_selesai" class="text-[11px] font-medium text-slate-700">Tanggal
                                    selesai</label>
                                <input id="tanggal_selesai" name="tanggal_selesai" type="date"
                                    value="{{ old('tanggal_selesai', $f['tanggal_selesai']) }}"
                                    @disabled($terkunci) class="{{ $inputKelas('tanggal_selesai') }}">
                                @error('tanggal_selesai')
                                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="waktu_selesai" class="text-[11px] font-medium text-slate-700">Waktu
                                    (WIB)</label>
                                <input id="waktu_selesai" name="waktu_selesai" type="time"
                                    value="{{ old('waktu_selesai', $f['waktu_selesai']) }}"
                                    @disabled($terkunci) class="{{ $inputKelas('waktu_selesai') }}">
                                @error('waktu_selesai')
                                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Footer form: keterangan batas + tombol simpan --}}
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="max-w-md text-[11px] text-slate-500">
                            @unless ($terkunci)
                                Durasi {{ $p['batas']['durasiMinimalMenit'] }} menit sampai
                                {{ $p['batas']['durasiMaksimalHari'] }} hari. Waktu mulai tidak boleh di masa lalu.
                            @else
                                Perubahan dinonaktifkan selama pemilihan berlangsung atau setelah selesai.
                            @endunless
                        </p>

                        <button type="submit" @disabled($terkunci) @class([
                            'rounded-xl border border-slate-200 bg-white px-5 py-2 text-xs font-semibold text-[#0B4CE0] shadow-sm transition focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/30',
                            'hover:bg-slate-50' => !$terkunci,
                            'cursor-not-allowed opacity-50' => $terkunci,
                        ])>
                            Simpan pengaturan
                        </button>
                    </div>
                </form>
            </section>

            {{-- 4. Kontrol pemungutan suara --}}
            <aside class="space-y-5">
                <section class="rounded-2xl border border-slate-200/70 bg-white p-6 shadow-sm">
                    <h3 class="text-sm font-semibold text-slate-900">Kontrol pemungutan suara</h3>

                    <div class="mt-4 space-y-3">
                        <button type="button" @click="showMulai = true" @disabled(!$p['bisaMulai'])
                            @class([
                                'w-full rounded-xl px-4 py-2.5 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/40',
                                'bg-[#0B4CE0] text-white shadow-sm hover:bg-[#083CB5]' => $p['bisaMulai'],
                                'cursor-not-allowed border border-slate-200 bg-white text-[#0B4CE0] opacity-50' => !$p[
                                    'bisaMulai'
                                ],
                            ])>
                            Mulai pemungutan suara
                        </button>

                        <button type="button" @click="showTutup = true; kataTutup = ''" @disabled(!$p['bisaTutup'])
                            @class([
                                'w-full rounded-xl px-4 py-2.5 text-xs font-semibold transition focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/40',
                                'bg-[#0B4CE0] text-white shadow-sm hover:bg-[#083CB5]' => $p['bisaTutup'],
                                'cursor-not-allowed border border-slate-200 bg-white text-[#0B4CE0] opacity-50' => !$p[
                                    'bisaTutup'
                                ],
                            ])>
                            Tutup pemungutan suara
                        </button>

                        @if ($status !== 'belum_dimulai')
                            <form method="POST" action="{{ route('admin.pengaturan.reset') }}"
                                onsubmit="return confirm('Reset status pemilihan kembali ke Belum Dimulai?')">
                                @csrf
                                <button type="submit"
                                    class="w-full rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-400/40">
                                    Reset ke Belum Dimulai
                                </button>
                            </form>
                        @endif
                    </div>

                    @if ($status === 'belum_dimulai')
                        <ul class="mt-4 space-y-1.5" aria-label="Prasyarat memulai pemungutan suara">
                            @foreach ($p['syarat'] as $s)
                                <li
                                    class="flex items-start gap-2 text-[11px] {{ $s['terpenuhi'] ? 'text-slate-600' : 'text-rose-600' }}">
                                    <span aria-hidden="true"
                                        class="mt-px font-bold">{{ $s['terpenuhi'] ? '✓' : '✕' }}</span>
                                    <span>{{ $s['label'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <p class="mt-4 text-[11px] leading-relaxed text-slate-500">
                        @if ($status === 'selesai')
                            Pemungutan suara telah ditutup dan tidak dapat dibuka kembali. Hasil tetap berstatus
                            sementara hingga diverifikasi.
                        @else
                            Penutupan membutuhkan konfirmasi. Hasil tetap berstatus sementara hingga diverifikasi.
                        @endif
                    </p>

                    <div class="mt-4 text-[11px] text-slate-500">
                        <p>Terakhir diperbarui</p>
                        <p class="mt-0.5 font-medium text-slate-700">
                            @if ($p['diperbaruiPada'])
                                {{ $p['diperbaruiOleh'] }} &middot; {{ $wib($p['diperbaruiPada']) }}
                            @else
                                Belum ada perubahan
                            @endif
                        </p>
                    </div>

                    @if ($p['riwayat'] !== [])
                        <details class="mt-4 border-t border-slate-100 pt-3">
                            <summary class="cursor-pointer text-[11px] font-semibold text-slate-600">Riwayat kontrol
                            </summary>
                            <ul class="mt-2 space-y-2">
                                @foreach ($p['riwayat'] as $r)
                                    <li class="text-[11px] leading-snug text-slate-500">
                                        <span class="font-medium text-slate-700">{{ $r['oleh'] }}</span>
                                        &middot; {{ $wib(\Carbon\Carbon::parse($r['waktu'], Aturan::ZONA_WAKTU)) }}
                                        <br>{{ $r['keterangan'] }}
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </section>
            </aside>
        </div>

        <p class="text-[10px] uppercase tracking-wide text-slate-400">
            Semua perubahan kontrol dicatat dalam riwayat aktivitas.
        </p>

        {{-- Modal: konfirmasi mulai --}}
        <div x-show="showMulai" x-transition.opacity style="display: none;"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" role="dialog"
            aria-modal="true" aria-labelledby="judul-mulai">
            <div @click.outside="showMulai = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h4 id="judul-mulai" class="text-base font-semibold text-slate-900">Mulai pemungutan suara?</h4>
                <p class="mt-2 text-xs leading-relaxed text-slate-600">
                    Pemungutan suara dibuka sekarang dan pemilih dapat langsung memberikan suara. Setelah dimulai,
                    pengaturan inti dan data kandidat <strong>terkunci</strong>. Waktu selesai tetap
                    {{ $wib($p['selesai']) }}.
                </p>

                <form method="POST" action="{{ route('admin.pengaturan.mulai') }}" class="mt-4">
                    @csrf
                    <label class="flex items-start gap-2 text-xs text-slate-700">
                        <input type="checkbox" name="konfirmasi_mulai" value="1"
                            class="mt-0.5 rounded border-slate-300 text-[#0B4CE0] focus:ring-[#0B4CE0]"
                            x-ref="cekMulai" @change="$refs.kirimMulai.disabled = !$refs.cekMulai.checked">
                        <span>Saya memahami data jadwal dan kandidat sudah benar.</span>
                    </label>
                    @error('konfirmasi_mulai')
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="mt-5 flex justify-end gap-2">
                        <button type="button" @click="showMulai = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                        <button type="submit" x-ref="kirimMulai" disabled
                            class="rounded-xl bg-[#0B4CE0] px-4 py-2 text-xs font-semibold text-white hover:bg-[#083CB5] disabled:cursor-not-allowed disabled:opacity-50">Mulai
                            sekarang</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: konfirmasi tutup --}}
        <div x-show="showTutup" x-transition.opacity style="display: none;"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4" role="dialog"
            aria-modal="true" aria-labelledby="judul-tutup">
            <div @click.outside="showTutup = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h4 id="judul-tutup" class="text-base font-semibold text-slate-900">Tutup pemungutan suara?</h4>
                <p class="mt-2 text-xs leading-relaxed text-slate-600">
                    Setelah ditutup, pemilih tidak dapat memberikan suara dan pemungutan suara
                    <strong>tidak dapat dibuka kembali</strong>. Hasil tetap berstatus sementara hingga diverifikasi.
                </p>

                <form method="POST" action="{{ route('admin.pengaturan.tutup') }}" class="mt-4 space-y-4">
                    @csrf

                    @if ($p['tutupDini'])
                        <div>
                            <label for="alasan" class="text-[11px] font-medium text-slate-700">
                                Alasan penutupan lebih awal
                                <span class="font-normal text-slate-500">(waktu selesai terjadwal
                                    {{ $wib($p['selesai']) }})</span>
                            </label>
                            <textarea id="alasan" name="alasan" rows="2" maxlength="300"
                                class="mt-1.5 block w-full resize-none rounded-xl border border-slate-200 bg-[#F3F6FC] px-3 py-2 text-xs text-slate-800 focus:border-[#0B4CE0] focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/30">{{ old('alasan') }}</textarea>
                            @error('alasan')
                                <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="konfirmasi" class="text-[11px] font-medium text-slate-700">
                            Ketik <span class="font-bold">{{ Aturan::KATA_KONFIRMASI_TUTUP }}</span> untuk melanjutkan
                        </label>
                        <input id="konfirmasi" name="konfirmasi" type="text" autocomplete="off"
                            x-model="kataTutup"
                            class="mt-1.5 block w-full rounded-xl border border-slate-200 bg-[#F3F6FC] px-3 py-2 text-xs text-slate-800 focus:border-[#0B4CE0] focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/30">
                        @error('konfirmasi')
                            <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showTutup = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                        <button type="submit" :disabled="kataTutup.trim() !== @js(Aturan::KATA_KONFIRMASI_TUTUP)"
                            class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50">Tutup
                            pemungutan suara</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
