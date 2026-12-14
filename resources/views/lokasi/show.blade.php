@extends('layouts.app')

@section('judul', $lokasi->nama_lokasi.' · Detail Lokasi')

@section('breadcrumb')
    <a href="{{ route('peta.index') }}" class="hover:text-[#0F2A1C]">Peta Tempat Sampah</a>
    <span class="mx-2 text-[#C5D0CA]">/</span>
    <span class="font-medium text-[#0F2A1C]">{{ $lokasi->kode_titik }}</span>
@endsection

@section('lebar', 'max-w-5xl')

@section('isi')
@php
    $punyaKoordinat = $lokasi->latitude !== null && $lokasi->longitude !== null;
    $tautanCatat = route('pindai.index', array_filter([
        'lokasi' => $lokasi->id_lokasi,
        'kode' => $lokasi->kode_perangkat,
    ]));
    $safeHex = static fn (?string $warna): string => is_string($warna) && preg_match('/^#[0-9a-fA-F]{6}$/', $warna) ? $warna : '#16a34a';
@endphp

<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('peta.index') }}"
               class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-700 hover:text-emerald-900">
                <span aria-hidden="true">&larr;</span>
                <span>Kembali ke Peta</span>
            </a>
            <div class="mt-3 flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold tracking-tight text-[#123524] sm:text-3xl">{{ $lokasi->nama_lokasi }}</h1>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">
                    <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                    Aktif
                </span>
            </div>
            @if ($lokasi->keterangan)
                <p class="mt-1.5 text-sm text-slate-600">{{ $lokasi->keterangan }}</p>
            @endif
        </div>

        <a href="{{ $tautanCatat }}"
           class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#16A34A] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#15803D] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#16A34A]/30">
            @include('partials.ikon', ['n' => 'pindai', 'c' => 'h-4 w-4'])
            <span>Catat Aktivitas di Titik Ini</span>
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)]">
        {{-- Identitas titik & mini-peta --}}
        <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Informasi Titik</h2>
                <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-100 bg-slate-50/80 p-3.5">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kode Titik</dt>
                        <dd class="mt-1 font-mono text-sm font-bold text-slate-900">{{ $lokasi->kode_titik }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/80 p-3.5">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Area / Gedung</dt>
                        <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $lokasi->area }}</dd>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50/80 p-3.5 sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Koordinat</dt>
                        <dd class="mt-1 font-mono text-sm text-slate-800">
                            @if ($punyaKoordinat)
                                {{ rtrim(rtrim(number_format((float) $lokasi->latitude, 6, '.', ''), '0'), '.') }},
                                {{ rtrim(rtrim(number_format((float) $lokasi->longitude, 6, '.', ''), '0'), '.') }}
                            @else
                                Belum tersedia
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            <div>
                <div class="mb-2 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-slate-800">Posisi pada Peta</h3>
                    <span class="text-xs text-slate-500">OpenStreetMap</span>
                </div>
                @if ($punyaKoordinat)
                    <div id="peta-detail"
                         data-lat="{{ $lokasi->latitude }}"
                         data-lng="{{ $lokasi->longitude }}"
                         data-nama="{{ $lokasi->nama_lokasi }}"
                         data-kode="{{ $lokasi->kode_titik }}"
                         class="z-0 h-56 w-full rounded-xl border border-slate-200 sm:h-64"
                         role="application"
                         aria-label="Peta posisi titik {{ $lokasi->nama_lokasi }}"></div>
                @else
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-500">
                        Koordinat titik belum tersedia.
                    </div>
                @endif
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h3 class="text-sm font-semibold text-slate-800">Fasilitas di Titik Ini</h3>
                @if ($fasilitas->isNotEmpty())
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ($fasilitas as $item)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-900">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span>
                                {{ $item }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="mt-1.5 text-sm text-slate-500">Informasi fasilitas belum ditambahkan.</p>
                @endif
            </div>
        </section>

        {{-- Kategori diterima, tidak diterima, dan jenis sampah per kategori --}}
        <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Kategori &amp; Jenis Sampah yang Diterima</h2>
                <p class="mt-1 text-xs text-slate-500">Pastikan jenis sampahmu termasuk dalam kategori yang diterima sebelum membuang di titik ini.</p>

                <div class="mt-4 space-y-3">
                    @forelse ($kategoriDiterima as $kelompok)
                        @php
                            $kat = $kelompok['kategori'];
                            $jenis = $kelompok['jenis'];
                            $warna = $safeHex($kat->warna_label);
                        @endphp
                        <article class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="h-3.5 w-3.5 shrink-0 rounded-full border border-black/10" style="background-color: {{ $warna }}"></span>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $kat->nama_kategori }}</h3>
                                    @if ($kat->kode)
                                        <span class="rounded bg-white/80 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-slate-600">{{ $kat->kode }}</span>
                                    @endif
                                </div>
                                <span class="rounded-full bg-emerald-700 px-2.5 py-0.5 text-[11px] font-semibold text-white">Diterima</span>
                            </div>

                            @if ($kat->deskripsi)
                                <p class="mt-2 text-xs leading-relaxed text-slate-600">{{ $kat->deskripsi }}</p>
                            @endif

                            <div class="mt-3">
                                <p class="text-xs font-semibold text-slate-700">Jenis sampah yang diterima:</p>
                                @if ($jenis->isNotEmpty())
                                    <ul class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach ($jenis as $namaJenis)
                                            <li class="rounded-lg border border-emerald-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-800">{{ $namaJenis }}</li>
                                        @endforeach
                                    </ul>
                                @elseif ($kat->cara_penanganan)
                                    <p class="mt-1 text-xs text-slate-600">{{ $kat->cara_penanganan }}</p>
                                @else
                                    <p class="mt-1 text-xs text-slate-500">Rincian jenis sampah untuk kategori ini belum tersedia.</p>
                                @endif
                            </div>

                            <div class="mt-3">
                                <a href="{{ route('panduan.kategori', $kat->id_kategori) }}"
                                   class="text-xs font-semibold text-emerald-700 hover:text-emerald-900">
                                    Lihat panduan {{ $kat->nama_kategori }} &rarr;
                                </a>
                            </div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500">Belum ada kategori diterima yang terdaftar pada titik ini.</p>
                    @endforelse
                </div>
            </div>

            @if ($kategoriTidakDiterima->isNotEmpty())
                <div class="border-t border-slate-100 pt-4">
                    <h3 class="text-sm font-semibold text-slate-700">Kategori Tidak Diterima di Titik Ini</h3>
                    <div class="mt-2.5 flex flex-wrap gap-2">
                        @foreach ($kategoriTidakDiterima as $kat)
                            <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-500">
                                <span class="h-2.5 w-2.5 rounded-full opacity-50" style="background-color: {{ $safeHex($kat->warna_label) }}"></span>
                                <span>{{ $kat->nama_kategori }}</span>
                                <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Tidak diterima</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

@if ($punyaKoordinat)
    @push('skrip')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    <script>
    (() => {
        const el = document.getElementById('peta-detail');
        if (!el || typeof L === 'undefined') return;

        const lat = parseFloat(el.dataset.lat);
        const lng = parseFloat(el.dataset.lng);
        if (Number.isNaN(lat) || Number.isNaN(lng)) return;

        const map = L.map(el).setView([lat, lng], 17);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const label = document.createElement('strong');
        label.textContent = (el.dataset.kode ? el.dataset.kode + ' · ' : '') + (el.dataset.nama || '');
        L.circleMarker([lat, lng], {
            radius: 10,
            color: '#15803d',
            weight: 2,
            fillColor: '#16a34a',
            fillOpacity: 0.9
        }).addTo(map).bindPopup(label).openPopup();

        window.setTimeout(() => map.invalidateSize(), 150);
    })();
    </script>
    @endpush
@endif
