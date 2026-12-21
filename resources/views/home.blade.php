@extends('layouts.app')

@section('judul', 'PilahKu - Pilah sampah dengan benar')
@section('halaman', 'Beranda')

@section('isi')
    <div class="grid gap-10 py-6 md:grid-cols-2 md:items-center md:py-12">
        <section>
            <p class="mb-4 inline-flex rounded-full bg-emerald-100 px-3 py-1 text-sm font-semibold text-emerald-800">Mulai dari rumah</p>
            <h1 class="max-w-xl text-4xl font-extrabold leading-tight tracking-tight text-slate-900 md:text-5xl">Pilah sampah dengan cara yang tepat.</h1>
            <p class="mt-5 max-w-lg text-lg leading-8 text-slate-600">Temukan panduan praktis untuk mengenali kategori sampah dan menyiapkannya sebelum disetorkan atau dibuang.</p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('panduan.index') }}" class="inline-flex h-11 items-center gap-2 rounded-xl bg-emerald-600 px-6 font-semibold text-white shadow-sm hover:bg-emerald-700">
                    Lihat Panduan <span aria-hidden="true">&rarr;</span>
                </a>
                <a href="{{ route('schedules.public') }}" class="inline-flex h-11 items-center gap-2 rounded-xl border border-[#DCE5E0] bg-white px-6 font-semibold text-[#0F2A1C] shadow-sm hover:bg-[#F5F7F6]">
                    Jadwal Pengangkutan
                </a>
            </div>
        </section>
        <aside class="rounded-3xl border border-emerald-100 bg-white p-8 shadow-sm md:p-10">
            <div class="mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-100 text-2xl" aria-hidden="true">♻</div>
            <h2 class="text-xl font-bold text-slate-900">Sampah terpilah lebih bermanfaat</h2>
            <p class="mt-3 leading-7 text-slate-600">Pilih topik panduan untuk membaca langkah pemilahan sesuai kategori sampah.</p>
        </aside>
    </div>
@endsection
