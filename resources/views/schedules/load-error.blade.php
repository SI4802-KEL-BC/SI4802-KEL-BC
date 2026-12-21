@extends('layouts.app')

@section('judul', 'Jadwal belum dapat dimuat | PilahKu')
@section('halaman', 'Jadwal Pengangkutan')
@section('lebar', 'max-w-xl')

@section('isi')
    <section class="mt-6 rounded-2xl border border-[#E4EBE7] bg-white p-8 text-center shadow-sm">
        <div class="mx-auto mb-4 grid h-11 w-11 place-items-center rounded-xl bg-[#FFF0ED] text-xl font-semibold text-[#9F3B2D]" aria-hidden="true">!</div>
        <h1 class="text-xl font-semibold text-[#0B2E1D]">Jadwal belum dapat dimuat</h1>
        <p class="mt-2 text-sm leading-6 text-[#6B7A72]">Terjadi kendala saat mengambil data jadwal. Coba muat ulang halaman beberapa saat lagi.</p>
        <a href="{{ route('schedules.public') }}" class="mt-5 inline-flex h-10 items-center rounded-lg bg-[#16A34A] px-4 text-sm font-semibold text-white hover:bg-[#15803D]">Muat ulang jadwal</a>
    </section>
@endsection
