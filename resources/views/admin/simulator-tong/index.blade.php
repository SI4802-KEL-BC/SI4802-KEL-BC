{{--
    PBI-13 · Admin: Simulator Tong (hanya APP_ENV selain production)
    Pengganti kamera tong selama alat fisiknya belum ada. Foto dikirim ke POST /api/perangkat/foto, sama seperti alat asli.
    Variabel dari controller:
        $daftarTong  Collection<LokasiTempatSampah> (relasi kategoriDiterima)
        $sesiAktif   Collection<SesiPembuangan> berkunci id_lokasi (sesi Aktif yang masih berlaku, relasi pengguna)
        $adaToken    bool, token perangkat tersedia di config
        $mock        ['label' => string, 'skor' => float] hasil identifikasi tiruan
        $ambang      ambang skor "Ragu"
    Session flash 'hasil_simulator': hasil kiriman terakhir (status HTTP, pesan, aktivitas).
--}}
@extends('layouts.app')

@section('judul', 'Simulator Tong · PilahKu')

@section('breadcrumb')
    <span>Admin</span>
    <span class="mx-2 text-[#B7C4BC]">/</span>
    <span class="font-semibold text-[#0F2A1C]">Simulator Tong</span>
@endsection

@section('isi')
@php
    $hasil = session('hasil_simulator');
    $inputKelas = 'h-10 w-full rounded-lg border border-[#DCE5E0] bg-white px-3 text-sm text-[#0F2A1C] shadow-sm outline-none transition focus:border-[#16A34A] focus:ring-4 focus:ring-[#16A34A]/10';
    $tombolPrimer = 'inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-[#16A34A] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#15803D] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#16A34A]/25';
@endphp

<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wide text-[#16A34A] uppercase">Alat bantu demo</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0B2E1D] sm:text-[28px]">Simulator Tong</h1>
        <p class="mt-1 text-sm text-[#6B7A72]">Menggantikan kamera tong selama alat fisiknya belum ada. Foto dikirim ke <code>POST /api/perangkat/foto</code> dengan token perangkat, persis seperti alat asli.</p>
    </div>
</div>

{{-- Cara pakai --}}
<div class="mt-6 flex items-start gap-3 rounded-2xl border border-[#FDE68A] bg-[#FFFBEB] px-5 py-4 text-sm">
    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#F59E0B] text-white">@include('partials.ikon', ['n' => 'info', 'c' => 'h-4 w-4'])</span>
    <div class="text-[#92400E]">
        <p class="font-semibold">Urutan demo</p>
        <p class="mt-0.5">1) Pengguna memindai QR tong (atau membuka <code>/pindai/{kode}</code>) sampai sesinya aktif. 2) Di sini pilih tong itu, unggah foto, lalu klik <strong>Kirim seperti kamera tong</strong>.
            Hasil identifikasi tiruan saat ini: label <strong>{{ $mock['label'] ?? '-' }}</strong>, skor <strong>{{ number_format((float) ($mock['skor'] ?? 0), 2, ',', '.') }}</strong>
            (di bawah {{ number_format($ambang, 2, ',', '.') }} = Ragu, masuk antrean Admin).</p>
    </div>
</div>

@unless ($adaToken)
    <div role="alert" class="mt-4 flex gap-3 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#B91C1C]">
        @include('partials.ikon', ['n' => 'peringatan', 'c' => 'mt-0.5 h-4 w-4 shrink-0'])
        <p>Token perangkat belum diatur. Isi <code>PILAHKU_DEVICE_TOKENS</code> di <code>.env</code>, lalu muat ulang halaman ini.</p>
    </div>
@endunless

@if ($errors->any())
    <div role="alert" class="mt-4 flex gap-3 rounded-xl border border-[#FECACA] bg-[#FEF2F2] px-4 py-3 text-sm text-[#B91C1C]">
        @include('partials.ikon', ['n' => 'peringatan', 'c' => 'mt-0.5 h-4 w-4 shrink-0'])
        <ul class="space-y-0.5">
            @foreach ($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Hasil kiriman terakhir --}}
@if ($hasil)
    @php
        $berhasil = $hasil['status'] >= 200 && $hasil['status'] < 300;
        $akt = $hasil['aktivitas'];
    @endphp
    <section id="hasil-simulator" class="mt-6 rounded-2xl border px-5 py-4 text-sm {{ $berhasil ? 'border-[#BBE5CA] bg-[#E8F7EE]' : 'border-[#FECACA] bg-[#FEF2F2]' }}">
        <p class="font-semibold {{ $berhasil ? 'text-[#15803D]' : 'text-[#B91C1C]' }}">
            HTTP {{ $hasil['status'] }} · {{ $hasil['pesan'] }}
        </p>
        <p class="mt-0.5 text-xs text-[#6B7A72]">Tong {{ $hasil['kode_perangkat'] }} · POST /api/perangkat/foto</p>

        @if ($hasil['errors'])
            <ul class="mt-2 list-disc pl-5 text-[#B91C1C]">
                @foreach ($hasil['errors'] as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        @endif

        @if ($akt)
            <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-3 sm:grid-cols-3">
                <div>
                    <dt class="text-xs text-[#6B7A72]">ID Aktivitas</dt>
                    <dd class="mt-1 font-semibold">{{ $akt['kode'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#6B7A72]">Pemilik</dt>
                    <dd class="mt-1 font-semibold">{{ $akt['pemilik'] ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#6B7A72]">Status</dt>
                    <dd class="mt-1">@include('partials.badge-status', ['status' => $akt['status']])</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#6B7A72]">Hasil tahap 1</dt>
                    <dd class="mt-1 font-semibold">{{ $hasil['hasil_tahap_1'] ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#6B7A72]">Kategori</dt>
                    <dd class="mt-1 font-semibold">{{ $akt['kategori'] ?? 'Belum dikenali' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#6B7A72]">Poin</dt>
                    <dd class="mt-1 font-semibold">{{ $akt['status'] === 'Terverifikasi' ? '+'.$akt['poin'] : ($akt['status'] === 'Ditolak' ? '0' : '–') }}</dd>
                </div>
            </dl>
            @if ($akt['alasan'])
                <p class="mt-3">Alasan: {{ $akt['alasan'] }}</p>
            @endif
            @if ($akt['di_antrean'])
                <a href="{{ route('admin.verifikasi.show', $akt['id']) }}" class="{{ $tombolPrimer }} mt-4">Tinjau di Verifikasi Manual</a>
            @endif
        @endif
    </section>
@endif

<div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
    {{-- Daftar tong + status sesi --}}
    <section class="overflow-hidden rounded-xl border border-[#E4EBE7] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
        <div class="border-b border-[#EEF2F0] bg-[#FAFCFB] p-4 sm:p-5">
            <h2 class="text-lg font-semibold">Tong sampah</h2>
            <p class="mt-1 text-sm text-[#6B7A72]">Foto hanya diterima untuk tong yang sedang punya sesi aktif (sudah dipindai pengguna).</p>
        </div>
        @if ($daftarTong->isEmpty())
            <div class="px-6 py-16 text-center text-sm text-[#6B7A72]">Belum ada tong sampah terdaftar.</div>
        @else
            <ul class="divide-y divide-[#EEF2F0]">
                @foreach ($daftarTong as $tong)
                    @php $sesi = $sesiAktif->get($tong->id_lokasi); @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 text-sm" data-tong="{{ $tong->kode_perangkat }}">
                        <div class="min-w-0">
                            <p class="font-semibold text-[#0B2E1D]">{{ $tong->nama_lokasi }} <span class="font-mono text-xs text-[#15803D]">{{ $tong->kode_perangkat }}</span></p>
                            <p class="text-xs text-[#6B7A72]">Menerima: {{ $tong->kategoriDiterima->pluck('nama_kategori')->join(', ') ?: '—' }}</p>
                        </div>
                        @if ($tong->status !== 'aktif')
                            <span class="inline-block rounded-full bg-[#FEE2E2] px-2.5 py-1 text-xs font-semibold text-[#B91C1C]">Tong nonaktif</span>
                        @elseif ($sesi)
                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset bg-[#E8F7EE] text-[#166534] ring-[#BBF7D0]">
                                Sesi aktif · {{ $sesi->pengguna?->nama_lengkap ?? 'Pengguna' }} · s.d. {{ $sesi->kedaluwarsa_pada->format('H:i') }}
                            </span>
                        @else
                            <span class="text-xs text-[#6B7A72]">Belum ada sesi aktif</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Form kamera tong --}}
    <section class="rounded-xl border border-[#E4EBE7] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)] p-6 sm:p-7">
        <h2 class="text-lg font-semibold">Kamera tong</h2>
        <form method="POST" action="{{ route('admin.simulator-tong.kirim') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <label class="block">
                <span class="mb-1.5 block text-xs font-medium text-[#4B5B53]">Tong (kode perangkat)</span>
                <select name="kode_perangkat" class="{{ $inputKelas }}">
                    <option value="">Pilih tong</option>
                    @foreach ($daftarTong as $tong)
                        <option value="{{ $tong->kode_perangkat }}" @selected(old('kode_perangkat') === $tong->kode_perangkat)>
                            {{ $tong->kode_perangkat }} · {{ $tong->nama_lokasi }}{{ $sesiAktif->has($tong->id_lokasi) ? ' (sesi aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1.5 block text-xs font-medium text-[#4B5B53]">Foto sampah (JPG/PNG, maks 5 MB)</span>
                <input type="file" name="foto" accept="image/jpeg,image/png" class="block w-full text-sm text-[#4B5B53]">
            </label>
            <button type="submit" class="{{ $tombolPrimer }} w-full" @disabled(! $adaToken)>
                @include('partials.ikon', ['n' => 'kamera', 'c' => 'h-4 w-4'])
                Kirim seperti kamera tong
            </button>
        </form>
    </section>
</div>
@endsection
