{{--
    Kerangka halaman Kelola Lokasi (PBI-10) di dalam layout utama PilahKu (sidebar & topbar bersama).
    Halaman anak memakai @section('title'), @section('content'), dan @push('scripts').
    CSS khusus halaman ini dibatasi di .pk-lokasi supaya tidak mengubah layout utama.
--}}
@extends('layouts.app')

@section('judul')@yield('title') · PilahKu @endsection
@section('lebar', 'max-w-7xl')

@section('breadcrumb')
    <span>Admin</span>
    <span class="mx-2 text-[#B7C4BC]">/</span>
    <span class="font-semibold text-[#0F2A1C]">Lokasi Tempat Sampah</span>
@endsection

@push('gaya')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
.pk-lokasi{--hijau: #16a34a; --tua: #123d26; --bg: #eef4f0; --garis: #dbe5de; --teks: #1b2a20; --abu: #6b7a70; --merah: #dc2626;}
.pk-lokasi .head{ display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 18px; }
.pk-lokasi h1{ font-size: 22px; margin: 0 0 4px; }
.pk-lokasi h2{ font-size: 16px; margin: 0; }
.pk-lokasi .muted{ color: var(--abu); font-size: 13px; }
.pk-lokasi .split{ display: grid; grid-template-columns: minmax(0, 1fr); gap: 20px; align-items: start; }
.pk-lokasi .split.with-panel{ grid-template-columns: minmax(0, 1fr) 380px; }
@media (max-width: 1000px){.pk-lokasi .split.with-panel{ grid-template-columns: 1fr; }}
.pk-lokasi .filters{ display: grid; grid-template-columns: 1fr 150px 150px auto; gap: 8px; margin-bottom: 12px; }
.pk-lokasi input[type=text],.pk-lokasi input[type=number],.pk-lokasi input[type=search],.pk-lokasi select{ width: 100%; padding: 9px 10px; border: 1px solid var(--garis); border-radius: 8px; font-size: 14px; background: #fff; }
.pk-lokasi table{ width: 100%; border-collapse: collapse; background: #fff; border: 1px solid var(--garis); border-radius: 10px; overflow: hidden; margin-bottom: 10px; }
.pk-lokasi th,.pk-lokasi td{ padding: 11px 12px; text-align: left; border-bottom: 1px solid #edf2ee; font-size: 14px; vertical-align: top; }
.pk-lokasi th{ font-size: 11px; text-transform: uppercase; color: var(--abu); background: #f7faf8; }
.pk-lokasi tr.pilih td{ background: #e9f6ee; }
.pk-lokasi .dot{ display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 4px; }
.pk-lokasi .badge{ padding: 2px 10px; border-radius: 999px; font-size: 12px; }
.pk-lokasi .badge.aktif{ background: #dcfce7; color: #166534; }
.pk-lokasi .badge.nonaktif{ background: #e5e7eb; color: #4b5563; }
.pk-lokasi .btn{ display: inline-block; padding: 9px 16px; background: var(--hijau); color: #fff; border: 0; border-radius: 8px; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; }
.pk-lokasi .btn-light{ background: #fff; color: var(--teks); border: 1px solid var(--garis); }
.pk-lokasi .aksi{ display: flex; gap: 12px; white-space: nowrap; }
.pk-lokasi .aksi form{ margin: 0; }
.pk-lokasi .lnk{ background: none; border: 0; padding: 0; font-size: 13px; font-weight: 600; color: var(--hijau); cursor: pointer; text-decoration: none; }
.pk-lokasi .lnk.merah{ color: var(--merah); }
.pk-lokasi .alert{ padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
.pk-lokasi .alert.ok{ background: #dcfce7; color: #166534; }
.pk-lokasi .alert.err{ background: #fee2e2; color: #991b1b; }
.pk-lokasi .alert ul{ margin: 0; padding-left: 18px; }
.pk-lokasi .panel{ background: #fff; border: 1px solid var(--garis); border-radius: 12px; padding: 18px; }
.pk-lokasi .panel-head{ display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.pk-lokasi .panel-head a{ font-size: 22px; line-height: 1; color: var(--abu); text-decoration: none; }
.pk-lokasi .panel label{ display: block; font-size: 12px; font-weight: 600; margin: 12px 0 4px; }
.pk-lokasi .dua{ display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.pk-lokasi #peta-mini{ height: 190px; border-radius: 8px; border: 1px solid var(--garis); margin-top: 12px; }
.pk-lokasi .chip{ display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; margin: 0 6px 6px 0; border: 1px solid var(--garis); border-radius: 999px; font-size: 13px; font-weight: 400 !important; cursor: pointer; }
.pk-lokasi .cek{ display: flex !important; align-items: center; gap: 8px; font-weight: 400 !important; }
.pk-lokasi .panel .aksi-form{ display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px; }
.pk-lokasi #peta-daftar{ height: 300px; border-radius: 10px; border: 1px solid var(--garis); margin-bottom: 14px; }
.pk-lokasi h1{font-weight:700;color:#0B2E1D;font-size:24px}.pk-lokasi h2{font-weight:650}
</style>
@endpush

@section('isi')
    <div class="pk-lokasi">
        {{-- Notifikasi berhasil ditampilkan layout utama (hilang sendiri setelah 5 detik). --}}
        @if ($errors->any())
            <div class="alert err">
                <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        @yield('content')
    </div>
@endsection

@push('skrip')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@stack('scripts')
@endpush
