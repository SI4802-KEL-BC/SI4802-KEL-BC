@extends('layouts.app')

@section('judul', 'Poin Saya · PilahKu')
@section('halaman', 'Poin Saya')

@section('isi')
<section role="alert" class="mx-auto max-w-2xl rounded-2xl border border-[#FECACA] bg-white p-6 shadow-sm sm:p-8">
    <div class="flex items-start gap-4">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[#FEF2F2] text-[#B91C1C]">
            @include('partials.ikon', ['n' => 'peringatan', 'c' => 'h-5 w-5'])
        </span>
        <div>
            <h1 class="text-xl font-semibold text-[#7F1D1D]">Saldo poin belum dapat dimuat</h1>
            <p class="mt-2 text-sm leading-relaxed text-[#6B4A4A]">Terjadi kesalahan saat memuat data saldo. Silakan muat ulang halaman.</p>
            <a href="{{ route('poin.index') }}" class="mt-5 inline-flex h-10 items-center justify-center rounded-lg bg-[#16A34A] px-4 text-sm font-semibold text-white hover:bg-[#15803D]">Muat Ulang</a>
        </div>
    </div>
</section>
@endsection
