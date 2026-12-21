{{--
    PBI-13 · Pindai QR Tong Sampah
    Pengguna memindai QR yang tertempel di tong sampah (URL tetap /pindai/{kode_perangkat}); itu membuat sesi atas
    namanya di tong tersebut, lalu kamera tong memotret dan mengirim foto ke API.
    Variabel dari controller:
        $sessionTtl        int     batas waktu sesi menunggu foto (detik)
        $sesiAktif         ?SesiPembuangan  sesi Aktif milik pengguna (relasi: lokasi)
        $aktivitasTerbaru  Collection<AktivitasPemilahan>  maks. 3 aktivitas terakhir (relasi: kategori, lokasi)
    Aksi:
        GET  /pindai/{kode}   tujuan URL di QR tong
        POST /pindai          field: kode_perangkat (input manual)
--}}
@extends('layouts.app')

@section('judul', 'Pindai QR · PilahKu')

@section('breadcrumb')
    <a href="{{ url('/aktivitas') }}" class="hover:text-[#0F2A1C]">Aktivitas Saya</a>
    <span class="mx-2 text-[#C5D0CA]">/</span>
    <span class="font-medium text-[#0F2A1C]">Pindai QR</span>
@endsection

@section('isi')
@php
    $sesiAktif = $sesiAktif ?? null;
    $aktivitasTerbaru = $aktivitasTerbaru ?? collect();
    $sisaDetik = $sesiAktif ? max(0, $sesiAktif->kedaluwarsa_pada->timestamp - now()->timestamp) : 0;
@endphp

<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-[#0B2E1D] sm:text-[28px]">Pindai QR Tong Sampah</h1>
        <p class="mt-1 text-sm text-[#6B7A72]">Pindai QR yang tertempel di tong sampah. Aktivitas pemilahanmu tercatat otomatis, tanpa isi formulir.</p>
    </div>
</div>

@if ($errors->any())
    <div role="alert" data-notifikasi class="mt-6 flex items-start gap-3 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] px-5 py-4">
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#DC2626] text-white">@include('partials.ikon', ['n' => 'silang', 'c' => 'h-4 w-4'])</span>
        <div class="text-sm">
            <p class="font-semibold text-[#B91C1C]">{{ $errors->has('foto') ? 'Foto belum bisa dikirim' : 'QR belum bisa dipakai' }}</p>
            <p class="mt-0.5 text-[#0F2A1C]">{{ $errors->first() }}</p>
        </div>
    </div>
@endif

{{-- Status sesi --}}
@if ($sesiAktif)
    <div id="kartu-sesi" class="mt-6 rounded-2xl border border-[#BBE5CA] bg-[#E8F7EE] px-5 py-4"
         data-url-status="{{ route('pindai.sesi.status', $sesiAktif->id_sesi) }}">
        <div class="flex items-start gap-3">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#16A34A] text-white">@include('partials.ikon', ['n' => 'centang', 'c' => 'h-4 w-4'])</span>
            <div class="min-w-0 flex-1 text-sm">
                <p class="font-semibold text-[#15803D]">QR berhasil dipindai di {{ $sesiAktif->lokasi->nama_lokasi ?? 'tempat sampah' }}</p>
                <p class="mt-0.5 text-[#0F2A1C]">Buang sampahmu lalu foto sampahnya di bawah sebelum
                    <strong>{{ $sesiAktif->kedaluwarsa_pada->format('H:i') }}</strong>. Kamera tong juga bisa memotretnya otomatis.</p>
                {{-- Diperbarui skrip di bawah: begitu foto masuk, halaman pindah ke hasil verifikasi. --}}
                <p id="status-tunggu" role="status" aria-live="polite" class="mt-2 flex items-center gap-2 font-medium text-[#15803D]">
                    <span class="h-2 w-2 animate-pulse rounded-full bg-[#16A34A]"></span>
                    <span id="teks-tunggu">Menunggu foto sampahmu…</span>
                </p>
                <div class="mt-3 flex items-center gap-3">
                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-white/70">
                        <div id="bilah-sesi" class="h-full rounded-full bg-[#16A34A] transition-[width] duration-1000 ease-linear" style="width: {{ $sessionTtl > 0 ? min(100, round($sisaDetik / $sessionTtl * 100)) : 0 }}%"></div>
                    </div>
                    <span id="hitung-mundur" data-sisa-detik="{{ $sisaDetik }}" class="font-mono text-sm font-bold tabular-nums text-[#15803D]">{{ sprintf('%02d:%02d', intdiv($sisaDetik, 60), $sisaDetik % 60) }}</span>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="mt-6 flex items-start gap-3 rounded-2xl border border-[#BBE5CA] bg-[#F1FAF4] px-5 py-4">
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[#16A34A] text-white">@include('partials.ikon', ['n' => 'info', 'c' => 'h-4 w-4'])</span>
        <div class="text-sm">
            <p class="font-semibold text-[#15803D]">Belum ada sesi aktif</p>
            <p class="mt-0.5 text-[#0F2A1C]">Dekati tong sampah yang sesuai dengan jenis sampahmu, lalu pindai QR yang tertempel di tong.</p>
        </div>
    </div>
@endif

<div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
    @if ($sesiAktif)
    {{-- Sesi aktif: QR sudah dipindai, sekarang foto sampahnya (kamera deteksi otomatis atau upload). --}}
    <section id="kartu-foto" class="self-start rounded-xl border border-[#E4EBE7] bg-white p-6 shadow-[0_1px_2px_rgba(16,24,40,0.04)] sm:p-8"
             data-url-deteksi="{{ route('pindai.deteksi') }}" data-url-foto="{{ route('pindai.foto') }}"
             data-ambang="{{ (float) config('pilahku.ambang_skor') }}">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">Foto Sampahmu</h2>
            <span class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full bg-[#E8F7EE] px-2.5 py-1 text-xs font-semibold text-[#15803D]">
                <span class="h-1.5 w-1.5 rounded-full bg-[#16A34A]"></span> Deteksi otomatis
            </span>
        </div>
        <p class="mt-1 text-sm text-[#6B7A72]">Arahkan kamera ke sampah yang kamu buang. Foto diambil otomatis setelah jenis sampahnya terdeteksi yakin.</p>

        {{-- A. Kamera deteksi otomatis --}}
        <div id="area-foto" class="relative mt-5 hidden overflow-hidden rounded-2xl bg-[#0F2A1C]">
            <video id="video-foto" class="aspect-[4/3] w-full object-cover" playsinline muted></video>
            <span id="label-deteksi" class="absolute left-3 top-3 hidden rounded-full bg-black/60 px-3 py-1.5 text-sm font-semibold text-white backdrop-blur-sm" aria-live="polite"></span>
            <div id="panel-otomatis" class="absolute inset-x-3 bottom-3 hidden items-center justify-between gap-3 rounded-xl bg-[#16A34A] px-4 py-3 text-sm font-semibold text-white shadow-lg">
                <span id="teks-otomatis">Terdeteksi</span>
                <button type="button" id="batal-otomatis" class="rounded-lg bg-white/20 px-3 py-1.5 text-xs font-semibold hover:bg-white/30">Batal</button>
            </div>
        </div>
        <div id="placeholder-foto" class="mt-5 flex flex-col items-center rounded-2xl border border-dashed border-[#D5E2DA] bg-[#F6FAF7] px-4 py-10 text-center">
            <span class="grid h-14 w-14 place-items-center rounded-full bg-[#E8F7EE] text-[#16A34A]">@include('partials.ikon', ['n' => 'kamera', 'c' => 'h-7 w-7'])</span>
            <p class="mt-3 text-sm font-semibold">Kamera untuk memotret sampah</p>
            <p class="mt-1 max-w-xs text-xs text-[#6B7A72]">Gambar dari kamera hanya dikirim untuk dikenali jenisnya; yang disimpan hanya foto yang kamu kirim.</p>
        </div>

        <p id="status-foto" class="mt-3 hidden rounded-xl bg-[#F5F7F6] px-4 py-2.5 text-sm text-[#6B7A72]" role="status"></p>

        <div class="mt-4 grid gap-2 sm:grid-cols-2">
            <button type="button" id="tombol-buka-kamera"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#16A34A] text-sm font-semibold text-white transition hover:bg-[#15803D] disabled:cursor-not-allowed disabled:opacity-50">
                @include('partials.ikon', ['n' => 'kamera', 'c' => 'h-4 w-4'])
                <span id="label-buka-kamera">Buka kamera</span>
            </button>
            <button type="button" id="tombol-ambil-foto" disabled
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-[#16A34A] text-sm font-semibold text-[#15803D] transition hover:bg-[#F1FAF4] disabled:cursor-not-allowed disabled:opacity-50">
                Ambil foto sekarang
            </button>
        </div>

        {{-- B. Upload gambar --}}
        <div class="mt-8 border-t border-[#EEF3F0] pt-6">
            <h3 class="text-sm font-semibold">Atau upload foto</h3>
            <p class="mt-1 text-xs text-[#6B7A72]">JPG atau PNG, maksimal 5 MB. Di HP, tombol ini juga bisa langsung membuka kamera.</p>
            <form id="form-upload-foto" method="POST" action="{{ route('pindai.foto') }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                @csrf
                <label for="input-foto" class="sr-only">Foto sampah</label>
                <input id="input-foto" name="foto" type="file" accept="image/*" capture="environment" required
                       class="block w-full text-sm text-[#4B5B53] file:mr-3 file:rounded-lg file:border-0 file:bg-[#E8F7EE] file:px-4 file:py-2 file:text-sm file:font-semibold file:text-[#15803D] hover:file:bg-[#DCF3E5]">
                <img id="pratinjau-foto" alt="Pratinjau foto sampah" class="hidden max-h-64 w-full rounded-xl border border-[#E4EBE7] object-contain">
                <button type="submit" id="tombol-kirim-upload"
                        class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-[#16A34A] text-sm font-semibold text-white transition hover:bg-[#15803D] disabled:opacity-50">Kirim foto</button>
            </form>
        </div>
    </section>
    @else
    {{-- Kartu pemindai --}}
    <section class="self-start rounded-xl border border-[#E4EBE7] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)] p-6 shadow-[0_1px_2px_rgba(15,42,28,.04)] sm:p-8">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">Pindai QR Tong</h2>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#E8F7EE] px-2.5 py-1 text-xs font-semibold text-[#15803D]">
                <span class="h-1.5 w-1.5 rounded-full bg-[#16A34A]"></span> HP &amp; laptop
            </span>
        </div>

        {{-- Pemindai kamera (di dalam web) --}}
        <div class="mt-6">
            <div id="area-kamera" class="relative hidden overflow-hidden rounded-2xl bg-[#0F2A1C]">
                <video id="video-kamera" class="aspect-square w-full object-cover sm:aspect-video" playsinline muted></video>
                <span class="pointer-events-none absolute left-6 top-6 h-10 w-10 rounded-tl-2xl border-l-4 border-t-4 border-[#4ADE80]"></span>
                <span class="pointer-events-none absolute right-6 top-6 h-10 w-10 rounded-tr-2xl border-r-4 border-t-4 border-[#4ADE80]"></span>
                <span class="pointer-events-none absolute bottom-6 left-6 h-10 w-10 rounded-bl-2xl border-b-4 border-l-4 border-[#4ADE80]"></span>
                <span class="pointer-events-none absolute bottom-6 right-6 h-10 w-10 rounded-br-2xl border-b-4 border-r-4 border-[#4ADE80]"></span>
            </div>

            <div id="placeholder-kamera" class="flex flex-col items-center rounded-2xl border border-dashed border-[#D5E2DA] bg-[#F6FAF7] px-4 py-10 text-center">
                <span class="grid h-14 w-14 place-items-center rounded-full bg-[#E8F7EE] text-[#16A34A]">@include('partials.ikon', ['n' => 'pindai', 'c' => 'h-7 w-7'])</span>
                <p class="mt-3 text-sm font-semibold">Arahkan kamera ke QR di tong sampah</p>
                <p class="mt-1 max-w-xs text-xs text-[#6B7A72]">Kamera hanya dipakai untuk membaca QR dan tidak menyimpan gambar.</p>
            </div>

            <p id="status-kamera" class="mt-3 hidden rounded-xl bg-[#F5F7F6] px-4 py-2.5 text-sm text-[#6B7A72]" role="status"></p>

            <button type="button" id="tombol-kamera"
                    class="mt-4 inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#16A34A] text-sm font-semibold text-white transition hover:bg-[#15803D] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#16A34A]/30">
                @include('partials.ikon', ['n' => 'kamera', 'c' => 'h-4 w-4'])
                <span id="label-kamera">Nyalakan kamera &amp; pindai</span>
            </button>
        </div>

        {{-- Cadangan: kode tong manual --}}
        <div class="mt-8 border-t border-[#EEF3F0] pt-6">
            <h3 class="text-sm font-semibold">Atau masukkan kode tong</h3>
            <p class="mt-1 text-xs text-[#6B7A72]">Kode tercetak di bawah QR pada tong, misalnya <code class="rounded bg-[#F5F7F6] px-1">DEV-0001</code>.</p>
            <form method="POST" action="{{ route('pindai.simpan') }}" class="mt-3 flex flex-col gap-3 sm:flex-row">
                @csrf
                <label for="kode_perangkat" class="sr-only">Kode tong</label>
                <input id="kode_perangkat" name="kode_perangkat" type="text" value="{{ old('kode_perangkat', request('kode')) }}" maxlength="30" autocomplete="off" autocapitalize="characters"
                       placeholder="DEV-0001" required
                       class="h-11 flex-1 rounded-xl border border-[#D5E2DA] px-4 font-mono text-sm outline-none placeholder:text-[#9AAFA2] focus:border-[#16A34A] focus:ring-4 focus:ring-[#16A34A]/10">
                <button type="submit" class="h-11 rounded-xl border border-[#16A34A] px-6 text-sm font-semibold text-[#15803D] transition hover:bg-[#F1FAF4]">Mulai Sesi</button>
            </form>
        </div>

        <p class="mt-6 text-xs leading-relaxed text-[#6B7A72]">
            Setelah QR dipindai, kamu punya {{ intdiv($sessionTtl, 60) }} menit untuk membuang sampah. Satu tong hanya melayani satu pengguna pada satu waktu.
            Kamera HP bawaan juga bisa dipakai: pindai QR-nya, lalu browser akan membuka halaman ini.
        </p>
    </section>
    @endif
    {{-- Kolom kanan --}}
    <div class="space-y-6">
        <section class="rounded-xl border border-[#E4EBE7] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)] p-6">
            <h2 class="text-base font-semibold">Cara Mencatat Aktivitas</h2>
            <ol class="mt-4 space-y-4">
                @foreach ([
                    ['pin', 'Dekati tong sampah', 'Pilih tong yang sesuai dengan jenis sampahmu.'],
                    ['pindai', 'Pindai QR di tong', 'Pakai kamera HP atau tombol pindai di halaman ini.'],
                    ['kamera', 'Foto sampahmu', 'Arahkan kamera ke sampah (atau upload foto); sistem memverifikasi otomatis.'],
                ] as $i => [$ikonLangkah, $judulLangkah, $teksLangkah])
                    <li class="flex gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#E8F7EE] text-[#15803D]">@include('partials.ikon', ['n' => $ikonLangkah, 'c' => 'h-[18px] w-[18px]'])</span>
                        <div>
                            <p class="text-sm font-semibold">{{ $i + 1 }}. {{ $judulLangkah }}</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-[#6B7A72]">{{ $teksLangkah }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="rounded-xl border border-[#E4EBE7] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)] p-6">
            <h2 class="text-base font-semibold">Ketentuan Poin</h2>
            <ul class="mt-4 space-y-3 text-sm">
                <li class="flex gap-2.5"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#16A34A]"></span><span>Sampah yang terdeteksi sesuai kategori tempat sampah langsung <strong>Terverifikasi</strong> dan mendapat poin.</span></li>
                <li class="flex gap-2.5"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#F59E0B]"></span><span>Jika hasil deteksi kurang yakin, aktivitas ditinjau Admin terlebih dahulu.</span></li>
                <li class="flex gap-2.5"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#DC2626]"></span><span>Kategori yang tidak sesuai akan <strong>Ditolak</strong> tanpa poin (tidak ada pengurangan poin).</span></li>
            </ul>
        </section>

        <section class="rounded-xl border border-[#E4EBE7] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)] p-6">
            <h2 class="text-base font-semibold">Aktivitas Terakhir</h2>
            @forelse ($aktivitasTerbaru as $item)
                <a href="{{ url('/aktivitas/' . $item->id_aktivitas) }}" class="-mx-2 mt-1 block rounded-xl px-2 py-2.5 transition first:mt-3 hover:bg-[#F5F7F6]">
                    <div class="flex items-center justify-between gap-2">
                        <p class="truncate text-sm font-semibold">{{ $item->kategori->nama_kategori ?? 'Belum dikenali' }}</p>
                        @include('partials.badge-status', ['status' => $item->status_verifikasi])
                    </div>
                    <p class="mt-0.5 truncate text-xs text-[#6B7A72]">{{ $item->lokasi->nama_lokasi ?? '-' }} · {{ $item->tanggal_waktu->translatedFormat('d M, H:i') }}</p>
                </a>
            @empty
                <div class="mt-3 flex flex-col items-center rounded-xl border border-dashed border-[#D5E2DA] px-4 py-6 text-center">
                    <span class="text-[#9AAFA2]">@include('partials.ikon', ['n' => 'kotak-masuk', 'c' => 'h-6 w-6'])</span>
                    <p class="mt-2 text-sm font-medium">Belum ada aktivitas</p>
                    <p class="text-xs text-[#6B7A72]">Aktivitas pertamamu muncul di sini setelah foto sampah diterima.</p>
                </div>
            @endforelse
        </section>
    </div>
</div>
@endsection

@push('skrip')
<script>
    // --- Hitung mundur sesi aktif ---
    (function () {
        const teks = document.getElementById('hitung-mundur');
        const bilah = document.getElementById('bilah-sesi');
        if (!teks) return;
        const total = {{ (int) $sessionTtl }};
        const batas = Date.now() + parseInt(teks.dataset.sisaDetik, 10) * 1000;
        const timer = setInterval(function () {
            const sisa = Math.max(0, Math.round((batas - Date.now()) / 1000));
            teks.textContent = String(Math.floor(sisa / 60)).padStart(2, '0') + ':' + String(sisa % 60).padStart(2, '0');
            bilah.style.width = (total > 0 ? Math.min(100, sisa / total * 100) : 0) + '%';
            const hampir = sisa <= 60;
            teks.classList.toggle('text-[#15803D]', !hampir);
            teks.classList.toggle('text-[#B45309]', hampir);
            bilah.classList.toggle('bg-[#16A34A]', !hampir);
            bilah.classList.toggle('bg-[#F59E0B]', hampir);
            if (sisa === 0) clearInterval(timer);
        }, 1000);
    })();

    // --- Menunggu foto dari kamera tong: pindah ke hasil verifikasi begitu aktivitas tercatat ---
    (function () {
        const kartu = document.getElementById('kartu-sesi');
        if (!kartu) return;
        const url = kartu.dataset.urlStatus;
        const teksTunggu = document.getElementById('teks-tunggu');
        let pewaktu = null;

        const berhenti = (pesan) => {
            clearInterval(pewaktu);
            if (pesan) teksTunggu.textContent = pesan;
        };

        async function periksa() {
            try {
                const r = await fetch(url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if ([401, 403, 404].includes(r.status)) { berhenti(); return; }
                if (!r.ok) return;
                const data = await r.json();

                if (data.aktivitas) {
                    berhenti('Foto diterima. Membuka hasil verifikasi…');
                    location.assign(data.aktivitas.url);
                } else if (data.status_sesi === 'Kedaluwarsa') {
                    berhenti('Sesi berakhir tanpa foto. Pindai QR tong lagi untuk mencoba ulang.');
                    setTimeout(() => location.reload(), 2500);
                } else if (data.status_sesi !== 'Aktif') {
                    berhenti();
                    location.reload();
                }
            } catch (e) { /* jaringan putus: coba lagi di putaran berikutnya */ }
        }

        pewaktu = setInterval(periksa, 2000);
        periksa();
    })();

    // --- Pemindai QR kamera (HP & laptop) ---
    (function () {
        const tombol = document.getElementById('tombol-kamera');
        const label = document.getElementById('label-kamera');
        const area = document.getElementById('area-kamera');
        const video = document.getElementById('video-kamera');
        const placeholder = document.getElementById('placeholder-kamera');
        const status = document.getElementById('status-kamera');
        const dasar = @json(url('/pindai'));
        if (!tombol) return; // sesi aktif: kartu pemindai QR diganti kartu foto sampah
        let stream = null, pewaktu = null;

        const info = (teks, galat) => {
            status.textContent = teks;
            status.classList.remove('hidden');
            status.classList.toggle('bg-[#FEF2F2]', !!galat);
            status.classList.toggle('text-[#B91C1C]', !!galat);
            status.classList.toggle('bg-[#F5F7F6]', !galat);
            status.classList.toggle('text-[#6B7A72]', !galat);
        };
        const berhenti = () => {
            clearInterval(pewaktu); pewaktu = null;
            if (stream) stream.getTracks().forEach((t) => t.stop());
            stream = null; video.srcObject = null;
            area.classList.add('hidden'); placeholder.classList.remove('hidden');
            label.textContent = 'Nyalakan kamera & pindai';
        };
        // Hanya kode tong yang diterima: alamat tujuan selalu dibangun dari situs ini, bukan dari isi QR.
        const ambilKode = (isi) => {
            try {
                const m = new URL(isi).pathname.match(/\/pindai\/([A-Za-z0-9_-]+)\/?$/);
                if (m) return m[1];
            } catch (e) { /* bukan URL */ }
            return /^[A-Za-z0-9_-]{1,30}$/.test(isi) ? isi : null;
        };

        // Pembaca QR: BarcodeDetector bawaan browser bila ada (Chrome Android/macOS); bila tidak (mis. Chrome di
        // Windows/Linux), pakai jsQR yang dimuat hanya saat dibutuhkan.
        const muatJsQR = () => new Promise((selesai, gagal) => {
            if (window.jsQR) return selesai();
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js';
            s.onload = selesai;
            s.onerror = () => gagal(new Error('jsQR tidak bisa dimuat'));
            document.head.appendChild(s);
        });
        async function siapkanPembaca() {
            if ('BarcodeDetector' in window) {
                const detektor = new BarcodeDetector({ formats: ['qr_code'] });
                return async () => { const hasil = await detektor.detect(video); return hasil.length ? hasil[0].rawValue : null; };
            }
            await muatJsQR();
            const kanvas = document.createElement('canvas');
            const ctx = kanvas.getContext('2d', { willReadFrequently: true });
            return async () => {
                if (!video.videoWidth) return null;
                const lebar = Math.min(640, video.videoWidth);
                const tinggi = Math.round(video.videoHeight * lebar / video.videoWidth);
                kanvas.width = lebar; kanvas.height = tinggi;
                ctx.drawImage(video, 0, 0, lebar, tinggi);
                const hasil = window.jsQR(ctx.getImageData(0, 0, lebar, tinggi).data, lebar, tinggi, { inversionAttempts: 'dontInvert' });
                return hasil ? hasil.data : null;
            };
        }

        tombol.addEventListener('click', async function () {
            if (stream) { berhenti(); status.classList.add('hidden'); return; }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                info('Kamera hanya bisa dipakai lewat HTTPS atau localhost. Masukkan kode tong di bawah.', true);
                return;
            }
            let baca;
            try {
                info('Menyiapkan pembaca QR…');
                baca = await siapkanPembaca();
            } catch (e) {
                info('Pembaca QR tidak bisa dimuat (butuh koneksi internet). Pakai kamera HP bawaan, atau masukkan kode tong di bawah.', true);
                return;
            }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            } catch (e) {
                info('Kamera tidak bisa diakses. Izinkan akses kamera, atau masukkan kode tong di bawah.', true);
                return;
            }
            video.srcObject = stream; await video.play();
            area.classList.remove('hidden'); placeholder.classList.add('hidden');
            label.textContent = 'Matikan kamera';
            info('Mencari QR…');
            let sibuk = false;
            pewaktu = setInterval(async function () {
                if (sibuk) return; // jangan menumpuk pembacaan bila satu frame lambat
                sibuk = true;
                try {
                    const isi = await baca();
                    if (!isi) return;
                    const kode = ambilKode(isi);
                    if (!kode) { info('QR ini bukan QR tong PilahKu.', true); return; }
                    berhenti();
                    info('QR terbaca, membuka sesi…');
                    window.location.href = dasar + '/' + encodeURIComponent(kode);
                } catch (e) { /* abaikan satu frame yang gagal */ } finally { sibuk = false; }
            }, 300);
        });
        window.addEventListener('pagehide', berhenti);
    })();

    // --- Foto sampah saat sesi aktif: kamera deteksi otomatis (A), upload (B), kirim ke /pindai/foto (C) ---
    (function () {
        const kartu = document.getElementById('kartu-foto');
        if (!kartu) return;

        const urlDeteksi = kartu.dataset.urlDeteksi;
        const urlFoto = kartu.dataset.urlFoto;
        const ambang = parseFloat(kartu.dataset.ambang) || 0.7;
        const token = document.querySelector('meta[name="csrf-token"]').content;
        const PERLU_BERTURUT = 3;   // label sama & yakin sebanyak ini => foto diambil otomatis
        const JEDA_DETEKSI = 1000;  // ms antar frame deteksi
        const HITUNG_MUNDUR = 3;    // detik sebelum foto otomatis dikirim

        const area = document.getElementById('area-foto');
        const video = document.getElementById('video-foto');
        const placeholder = document.getElementById('placeholder-foto');
        const labelDeteksi = document.getElementById('label-deteksi');
        const panelOtomatis = document.getElementById('panel-otomatis');
        const teksOtomatis = document.getElementById('teks-otomatis');
        const status = document.getElementById('status-foto');
        const tombolKamera = document.getElementById('tombol-buka-kamera');
        const labelKamera = document.getElementById('label-buka-kamera');
        const tombolAmbil = document.getElementById('tombol-ambil-foto');

        let stream = null, pewaktu = null, sibuk = false, mengirim = false;
        let terakhir = null, berturut = 0, hitung = null, jedaUlang = 0;

        const info = (teks, galat) => {
            status.textContent = teks;
            status.classList.remove('hidden');
            status.classList.toggle('bg-[#FEF2F2]', !!galat);
            status.classList.toggle('text-[#B91C1C]', !!galat);
        };
        const namaHasil = (d) => d.kategori || (d.label === 'lainnya' ? 'Bukan sampah yang dikenali' : 'Belum dikenali');
        const persen = (skor) => Math.round(skor * 100) + '%';

        // Kamera di browser hanya boleh di HTTPS atau localhost.
        const bisaKamera = window.isSecureContext && navigator.mediaDevices && navigator.mediaDevices.getUserMedia;
        if (!bisaKamera) {
            tombolKamera.disabled = true;
            info('Kamera hanya bisa dipakai lewat HTTPS atau localhost. Silakan upload foto di bawah.', true);
        }

        function hentikanDeteksi() {
            clearInterval(pewaktu); pewaktu = null;
            batalOtomatis(false);
        }

        function matikanKamera() {
            hentikanDeteksi();
            if (stream) stream.getTracks().forEach((t) => t.stop());
            stream = null;
            area.classList.add('hidden'); placeholder.classList.remove('hidden');
            labelDeteksi.classList.add('hidden');
            tombolAmbil.disabled = true;
            labelKamera.textContent = 'Buka kamera';
        }

        function gambarDariVideo(lebarMaks, kualitas) {
            const lebar = Math.min(lebarMaks, video.videoWidth);
            const tinggi = Math.round(video.videoHeight * lebar / video.videoWidth);
            const kanvas = document.createElement('canvas');
            kanvas.width = lebar; kanvas.height = tinggi;
            kanvas.getContext('2d').drawImage(video, 0, 0, lebar, tinggi);
            return new Promise((selesai) => kanvas.toBlob(selesai, 'image/jpeg', kualitas));
        }

        async function kirimFoto(blob, nama) {
            if (mengirim) return;
            mengirim = true;
            hentikanDeteksi();
            tombolAmbil.disabled = true; tombolKamera.disabled = true;
            info('Mengirim foto dan memeriksa jenis sampah…');
            const data = new FormData();
            data.append('foto', blob, nama);
            try {
                const r = await fetch(urlFoto, {
                    method: 'POST', body: data, credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const isi = await r.json().catch(() => ({}));
                if (r.ok && isi.redirect) {
                    if (stream) stream.getTracks().forEach((t) => t.stop());
                    info('Foto diterima. Membuka hasil verifikasi…');
                    location.assign(isi.redirect);
                    return;
                }
                const pesan = isi.message || (isi.errors && Object.values(isi.errors)[0][0]) || 'Foto gagal dikirim. Coba lagi.';
                info(pesan, true);
            } catch (e) {
                info('Koneksi terputus. Coba kirim lagi.', true);
            }
            mengirim = false;
            tombolKamera.disabled = !bisaKamera;
            if (stream) { tombolAmbil.disabled = false; mulaiDeteksi(); }
        }

        async function ambilFotoPenuh() {
            if (!stream || !video.videoWidth) return;
            const blob = await gambarDariVideo(1600, 0.9);
            if (blob) kirimFoto(blob, 'kamera.jpg');
        }

        function batalOtomatis(dariPengguna) {
            clearInterval(hitung); hitung = null;
            panelOtomatis.classList.add('hidden'); panelOtomatis.classList.remove('flex');
            terakhir = null; berturut = 0;
            if (dariPengguna) {
                jedaUlang = Date.now() + 3000; // beri waktu memperbaiki posisi sampah
                info('Pengambilan otomatis dibatalkan. Deteksi berjalan lagi sebentar lagi.');
                mulaiDeteksi();
            }
        }

        function mulaiHitungMundur(d) {
            clearInterval(pewaktu); pewaktu = null; // berhenti mendeteksi selama hitung mundur
            let sisa = HITUNG_MUNDUR;
            const tulis = () => { teksOtomatis.textContent = `Terdeteksi: ${namaHasil(d)} ${persen(d.skor)} · foto dikirim dalam ${sisa}…`; };
            tulis();
            panelOtomatis.classList.remove('hidden'); panelOtomatis.classList.add('flex');
            hitung = setInterval(() => {
                sisa -= 1;
                if (sisa <= 0) { clearInterval(hitung); hitung = null; panelOtomatis.classList.add('hidden'); ambilFotoPenuh(); return; }
                tulis();
            }, 1000);
        }

        async function deteksiSatuFrame() {
            if (sibuk || mengirim || hitung || !video.videoWidth || Date.now() < jedaUlang) return;
            sibuk = true;
            try {
                const blob = await gambarDariVideo(320, 0.7);
                const data = new FormData();
                data.append('foto', blob, 'frame.jpg');
                const r = await fetch(urlDeteksi, {
                    method: 'POST', body: data, credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (r.status === 429) return; // terlalu sering: lewati satu frame
                const d = await r.json();
                if (!r.ok || !d.tersedia) {
                    hentikanDeteksi();
                    labelDeteksi.classList.add('hidden');
                    info('Deteksi otomatis tidak tersedia, silakan upload foto atau tekan "Ambil foto sekarang".', true);
                    return;
                }
                labelDeteksi.textContent = `${namaHasil(d)} · ${persen(d.skor)}`;
                labelDeteksi.classList.remove('hidden');

                const yakin = d.skor >= ambang && d.kategori && d.label !== 'lainnya';
                berturut = yakin && terakhir === d.label ? berturut + 1 : (yakin ? 1 : 0);
                terakhir = yakin ? d.label : null;
                if (berturut >= PERLU_BERTURUT) mulaiHitungMundur(d);
            } catch (e) {
                /* satu frame gagal: coba lagi di putaran berikutnya */
            } finally {
                sibuk = false;
            }
        }

        function mulaiDeteksi() {
            if (pewaktu || !stream) return;
            pewaktu = setInterval(deteksiSatuFrame, JEDA_DETEKSI);
        }

        tombolKamera.addEventListener('click', async () => {
            if (stream) { matikanKamera(); return; }
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 } }, audio: false });
            } catch (e) {
                info('Kamera tidak bisa dibuka (izin ditolak atau tidak ada kamera). Silakan upload foto di bawah.', true);
                return;
            }
            video.srcObject = stream;
            await video.play();
            area.classList.remove('hidden'); placeholder.classList.add('hidden');
            labelKamera.textContent = 'Matikan kamera';
            tombolAmbil.disabled = false;
            info('Arahkan kamera ke sampahmu…');
            mulaiDeteksi();
        });
        tombolAmbil.addEventListener('click', ambilFotoPenuh);
        document.getElementById('batal-otomatis').addEventListener('click', () => batalOtomatis(true));
        window.addEventListener('pagehide', matikanKamera);

        // B. Upload: pratinjau sebelum dikirim (form biasa, divalidasi server).
        const inputFoto = document.getElementById('input-foto');
        const pratinjau = document.getElementById('pratinjau-foto');
        inputFoto.addEventListener('change', () => {
            const file = inputFoto.files[0];
            if (!file) { pratinjau.classList.add('hidden'); return; }
            pratinjau.src = URL.createObjectURL(file);
            pratinjau.classList.remove('hidden');
        });
        document.getElementById('form-upload-foto').addEventListener('submit', () => {
            document.getElementById('tombol-kirim-upload').disabled = true;
            hentikanDeteksi();
        });
    })();
</script>
@endpush
