@extends('layouts.app')

@section('judul', 'Lokasi Tidak Tersedia · PilahKu')

@section('breadcrumb')
    <a href="{{ route('peta.index') }}" class="hover:text-[#0F2A1C]">Peta Tempat Sampah</a>
    <span class="mx-2 text-[#C5D0CA]">/</span>
    <span class="font-medium text-[#0F2A1C]">Tidak tersedia</span>
@endsection

@section('lebar', 'max-w-2xl')

@section('isi')
<section class="rounded-2xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8" role="status">
    <span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-amber-100 text-amber-700">
        @include('partials.ikon', ['n' => 'pin', 'c' => 'h-6 w-6'])
    </span>
    <h1 class="mt-4 text-xl font-bold text-[#123524] sm:text-2xl">Lokasi tidak lagi tersedia.</h1>
    <p class="mt-2 text-sm text-slate-600">
        Titik lokasi tempat sampah ini sudah dinonaktifkan atau tidak ditemukan di sistem. Silakan pilih titik aktif lainnya di peta.
    </p>
    <div class="mt-6">
        <a href="{{ route('peta.index') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-[#16A34A] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#15803D]">
            <span aria-hidden="true">&larr;</span>
            <span>Kembali ke Peta</span>
        </a>
    </div>
</section>
@endsection
