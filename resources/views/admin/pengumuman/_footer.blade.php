@php
    $inputKelas = fn(
        string $nama,
    ): string => 'mt-1.5 block w-full rounded-lg border bg-white px-3 py-2.5 text-xs text-slate-800 transition focus:border-[#0B4CE0] focus:outline-none focus:ring-2 focus:ring-[#0B4CE0]/30 ' .
        ($errors->has($nama) ? 'border-rose-300' : 'border-slate-200');

    $nilai = fn(string $nama): string => (string) old($nama, $pengaturan[$nama] ?? '');

    // Setiap kolom: [name, label, placeholder, maxlength, type]
    $identitas = [
        ['footer_nama_situs', 'Nama situs', 'CSSMoRA E-VOTING', 60, 'text'],
        ['tagline_footer', 'Tagline', 'Loyalitas Tanpa Batas', 80, 'text'],
    ];

    $namaTautan = [
        ['footer_tautan_nama_1', 'Nama tautan 1', 'Tentang CSSMoRA', 40, 'text'],
        ['footer_tautan_nama_2', 'Nama tautan 2', 'Bantuan', 40, 'text'],
        ['footer_tautan_nama_3', 'Nama tautan 3', 'Kontak', 40, 'text'],
    ];

    $urlTautan = [
        ['link_tentang', 'URL tujuan 1', '/tentang', 200, 'text'],
        ['link_bantuan', 'URL tujuan 2', '/bantuan', 200, 'text'],
        ['link_kontak', 'URL tujuan 3', '/kontak', 200, 'text'],
    ];

    $sosial = [
        ['link_youtube', 'YouTube · URL', 'Masukkan URL YouTube', 200, 'text'],
        ['link_instagram', 'Instagram · URL', 'Masukkan URL Instagram', 200, 'text'],
        ['email_kontak', 'Email · alamat', 'Masukkan alamat email', 120, 'email'],
    ];
@endphp

<form method="POST" action="{{ route('admin.pengumuman.footer') }}" class="space-y-5" novalidate>
    @csrf
    @method('PUT')

    {{-- Identitas footer --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900">Identitas footer</h3>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @foreach ($identitas as [$nama, $label, $placeholder, $maks, $tipe])
                <div>
                    <label for="{{ $nama }}"
                        class="text-[11px] font-medium text-slate-700">{{ $label }}</label>
                    <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe }}"
                        maxlength="{{ $maks }}" placeholder="{{ $placeholder }}" value="{{ $nilai($nama) }}"
                        class="{{ $inputKelas($nama) }}">
                    @error($nama)
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <div class="md:col-span-2">
                <label for="footer_hak_cipta" class="text-[11px] font-medium text-slate-700">Teks hak cipta</label>
                <input id="footer_hak_cipta" name="footer_hak_cipta" type="text" maxlength="160"
                    placeholder="Copyright © 2026 CSSMoRA Nasional, All rights reserved."
                    value="{{ $nilai('footer_hak_cipta') }}" class="{{ $inputKelas('footer_hak_cipta') }}">
                @error('footer_hak_cipta')
                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    {{-- Tautan footer --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900">Tautan footer</h3>
        <p class="mt-1.5 text-xs text-slate-500">
            Ubah nama dan tujuan tautan navigasi pada footer. Kosongkan nama untuk menyembunyikan tautan.
        </p>

        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach (array_merge($namaTautan, $urlTautan) as [$nama, $label, $placeholder, $maks, $tipe])
                <div>
                    <label for="{{ $nama }}"
                        class="text-[11px] font-medium text-slate-700">{{ $label }}</label>
                    <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe }}"
                        maxlength="{{ $maks }}" placeholder="{{ $placeholder }}" value="{{ $nilai($nama) }}"
                        class="{{ $inputKelas($nama) }}">
                    @error($nama)
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>
    </section>

    {{-- Media sosial dan kontak --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900">Media sosial dan kontak</h3>

        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach ($sosial as [$nama, $label, $placeholder, $maks, $tipe])
                <div>
                    <label for="{{ $nama }}"
                        class="text-[11px] font-medium text-slate-700">{{ $label }}</label>
                    <input id="{{ $nama }}" name="{{ $nama }}" type="{{ $tipe }}"
                        maxlength="{{ $maks }}" placeholder="{{ $placeholder }}" value="{{ $nilai($nama) }}"
                        class="{{ $inputKelas($nama) }}">
                    @error($nama)
                        <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>

        <p class="mt-3 text-[11px] text-slate-500">Kosongkan kolom untuk menyembunyikan ikon dari footer.</p>
    </section>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-[11px] text-slate-500">Perubahan footer berlaku untuk seluruh halaman.</p>
        <div class="flex gap-2">
            <a href="{{ route('admin.pengumuman.index', ['tab' => 'footer']) }}"
                class="rounded-lg border border-slate-200 bg-white px-6 py-2.5 text-xs font-semibold text-[#0B4CE0] transition hover:bg-slate-50">Batal</a>
            <button type="submit"
                class="rounded-lg bg-[#0B4CE0] px-6 py-2.5 text-xs font-semibold text-white transition hover:bg-[#083CB5]"
                style="background-color: #0B4CE0;">Simpan perubahan</button>
        </div>
    </div>
</form>
