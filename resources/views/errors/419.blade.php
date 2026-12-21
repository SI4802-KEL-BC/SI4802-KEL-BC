{{-- 419: token CSRF tidak cocok (halaman terbuka terlalu lama atau sesi sempat berganti). --}}
@extends('layouts.app')

@section('judul', 'Halaman kedaluwarsa · PilahKu')
@section('polos', '1')

@section('isi')
    <section class="rounded-2xl border border-[#E4EBE7] bg-white p-8 text-center shadow-sm">
        <div class="mx-auto mb-4 grid h-12 w-12 place-items-center rounded-xl bg-[#FEF3C7] text-xl font-semibold text-[#92400E]" aria-hidden="true">!</div>
        <h1 class="text-xl font-semibold text-[#0B2E1D]">Halaman sudah kedaluwarsa</h1>
        <p class="mt-2 text-sm leading-6 text-[#6B7A72]">
            Halaman ini terbuka terlalu lama atau sesimu berganti, jadi formulirnya tidak bisa dikirim.
            Muat ulang halaman lalu coba lagi.
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-2">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('login') }}"
               class="inline-flex h-10 items-center rounded-lg bg-[#16A34A] px-4 text-sm font-semibold text-white hover:bg-[#15803D]">Muat ulang halaman</a>
            <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded-lg border border-[#DCE5E0] bg-white px-4 text-sm font-semibold text-[#0F2A1C] hover:bg-[#F5F7F6]">Ke halaman masuk</a>
        </div>
    </section>
@endsection
