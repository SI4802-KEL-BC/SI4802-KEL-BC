@extends('layouts.app')

@section('judul', 'Pengingat Jadwal | PilahKu')
@section('halaman', 'Pengingat Jadwal')
@section('lebar', 'max-w-5xl')

@section('isi')
@php
    $namaHari = ['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu'];
    $warnaAman = static fn (?string $warna): string => is_string($warna) && preg_match('/^#[0-9a-fA-F]{6}$/', $warna) ? $warna : '#16A34A';
    $jumlahAktif = $jadwalAktif->filter(fn ($j) => (bool) ($pengingatSaya->get($j->id_jadwal)?->aktif ?? false))->count();
@endphp

<div class="space-y-6">
    {{-- Judul halaman --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex items-start gap-4">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-[#DCFCE7] text-[#15803D]">
                @include('partials.ikon', ['n' => 'jam', 'c' => 'h-6 w-6'])
            </span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#123524] sm:text-3xl">Pengingat Jadwal</h1>
                <p class="mt-1 max-w-2xl text-sm text-slate-600">Atur waktu pengingat sebelum jam pengangkutan. Pengingat dikirim ke email kampus yang terdaftar pada akun Anda.</p>
            </div>
        </div>
        @if ($jadwalAktif->isNotEmpty())
            <div class="flex shrink-0 gap-3 text-sm">
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Jadwal aktif</p>
                    <p class="text-lg font-bold text-slate-900">{{ $jadwalAktif->count() }}</p>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 shadow-sm">
                    <p class="text-xs font-medium text-emerald-700">Pengingat tersimpan</p>
                    <p class="text-lg font-bold text-emerald-800">{{ $jumlahAktif }}</p>
                </div>
            </div>
        @endif
    </div>

    @if ($jadwalAktif->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-sm">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-slate-100 text-slate-500">
                @include('partials.ikon', ['n' => 'kalender', 'c' => 'h-6 w-6'])
            </span>
            <p class="mt-4 font-semibold text-slate-800">Belum ada jadwal pengangkutan aktif.</p>
            <p class="mt-1 text-sm text-slate-500">Pengingat bisa diatur setelah Admin menambahkan jadwal pengangkutan.</p>
        </div>
    @else
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($jadwalAktif as $jadwal)
                @php
                    $pengingat = $pengingatSaya->get($jadwal->id_jadwal);
                    $tanggalInfo = $tanggalPengangkutan->get($jadwal->id_jadwal);
                    $jamAngkut = substr($jadwal->jam_angkut, 0, 5);
                    $warna = $warnaAman($jadwal->category->warna_label ?? null);
                    $adaError = $errors->has('waktu_pengingat') && old('id_jadwal') == $jadwal->id_jadwal;
                    $pola = match ($jadwal->pola) {
                        'mingguan' => 'Setiap '.($namaHari[$jadwal->hari] ?? ucfirst((string) $jadwal->hari)),
                        'sekali' => 'Sekali',
                        'siklus' => 'Setiap '.$jadwal->interval_hari.' hari',
                        default => ucfirst((string) $jadwal->pola),
                    };
                @endphp
                <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md"
                         aria-labelledby="jadwal-{{ $jadwal->id_jadwal }}">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full ring-4 ring-slate-50" style="background-color: {{ $warna }}"></span>
                            <h2 id="jadwal-{{ $jadwal->id_jadwal }}" class="text-base font-bold text-slate-900">{{ $jadwal->category->nama_kategori }}</h2>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">{{ $pola }}</span>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-xl bg-slate-50 px-3 py-2.5">
                            <dt class="text-xs font-medium text-slate-500">{{ $tanggalInfo['sudahLewat'] ? 'Pengangkutan sudah lewat' : 'Pengangkutan' }}</dt>
                            <dd class="mt-0.5 font-semibold {{ $tanggalInfo['sudahLewat'] ? 'text-slate-500' : 'text-slate-900' }}">{{ $tanggalInfo['tanggal']->format('d/m/Y') }}</dd>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2.5">
                            <dt class="text-xs font-medium text-slate-500">Jam angkut</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">Pukul {{ $jamAngkut }} WIB</dd>
                        </div>
                    </dl>

                    <p class="mt-3 flex items-start gap-2 text-sm text-slate-600">
                        @include('partials.ikon', ['n' => 'pin', 'c' => 'mt-0.5 h-4 w-4 shrink-0 text-slate-400'])
                        <span>{{ $jadwal->semua_area ? 'Semua area' : ($jadwal->locations->pluck('nama_lokasi')->implode(', ') ?: 'Semua titik') }}</span>
                    </p>

                    <form class="mt-5 border-t border-slate-100 pt-4" method="POST" action="{{ route('pengingat.simpan') }}">
                        @csrf
                        <input type="hidden" name="id_jadwal" value="{{ $jadwal->id_jadwal }}">
                        <div class="flex flex-col items-start gap-3">
                            <div class="w-full">
                                <label for="waktu-{{ $jadwal->id_jadwal }}" class="mb-1.5 block text-sm font-semibold text-slate-700">Waktu pengingat</label>
                                <input id="waktu-{{ $jadwal->id_jadwal }}" type="time" name="waktu_pengingat"
                                       max="{{ $jamAngkut }}"
                                       aria-invalid="{{ $adaError ? 'true' : 'false' }}"
                                       aria-describedby="bantuan-{{ $jadwal->id_jadwal }}"
                                       oninvalid="this.setCustomValidity(this.validity.valueMissing ? 'Pilih waktu pengingat.' : 'Pengingat harus sebelum {{ $jamAngkut }}.')"
                                       oninput="this.setCustomValidity('')"
                                       value="{{ old('id_jadwal') == $jadwal->id_jadwal ? old('waktu_pengingat') : substr($pengingat?->waktu_pengingat ?? '', 0, 5) }}" required
                                       class="w-full rounded-xl border {{ $adaError ? 'border-red-400 ring-2 ring-red-100' : 'border-slate-300' }} bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100">
                                <p id="bantuan-{{ $jadwal->id_jadwal }}" class="mt-1.5 text-xs text-slate-500">Harus sebelum pukul {{ $jamAngkut }}.</p>
                                @if ($adaError)
                                    <p class="mt-1 text-xs font-medium text-red-700" role="alert">{{ $errors->first('waktu_pengingat') }}</p>
                                @endif
                            </div>
                            <label class="inline-flex h-[42px] shrink-0 cursor-pointer items-center whitespace-nowrap gap-2.5 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50">
                                <input type="hidden" name="aktif" value="0">
                                <input type="checkbox" name="aktif" value="1" @checked(old('id_jadwal') == $jadwal->id_jadwal ? old('aktif') : ($pengingat?->aktif ?? true)) class="h-4 w-4 cursor-pointer rounded accent-[#15803D]">
                                Aktifkan pengingat
                            </label>
                        </div>
                        <button class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#16A34A] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#15803D] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#16A34A]/30" type="submit">
                            Simpan pengaturan
                        </button>
                    </form>
                </section>
            @endforeach
        </div>
    @endif

    @error('id_jadwal')<p class="text-sm font-medium text-red-700" role="alert">{{ $message }}</p>@enderror
    @error('aktif')<p class="text-sm font-medium text-red-700" role="alert">{{ $message }}</p>@enderror
</div>
@endsection

@if (session('success'))
    @push('skrip')
    <script>
        // Notifikasi berhasil disimpan hilang sendiri setelah 3 detik.
        window.setTimeout(() => document.querySelectorAll('[data-notifikasi]').forEach(el => el.remove()), 3000);
    </script>
    @endpush
@endif
