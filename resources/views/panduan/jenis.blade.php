@extends('layouts.app')

@section('judul')
{{ $jenis->nama_jenis }} - Panduan PilahKu
@endsection
@section('halaman', 'Panduan Pemilahan')
@section('lebar', 'max-w-4xl')

@section('isi')
<div>
        <a href="{{ route('panduan.index', ['keyword' => $jenis->nama_jenis]) }}" class="text-sm font-bold text-emerald-700 hover:text-emerald-900">&larr; Kembali ke hasil pencarian</a>
        <article class="mt-6 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <div class="bg-emerald-700 px-7 py-8 text-white sm:px-10 sm:py-10">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-100">Jenis sampah</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">{{ $jenis->nama_jenis }}</h1>
                <p class="mt-2 text-emerald-100">Kategori {{ $jenis->kategori->nama_kategori }}</p>
            </div>
            <div class="space-y-7 px-7 py-8 sm:px-10 sm:py-10">
                @if ($jenis->kategori->deskripsi)
                    <section>
                        <h2 class="font-extrabold text-slate-900">Deskripsi</h2>
                        <p class="mt-2 leading-7 text-slate-600">{{ $jenis->kategori->deskripsi }}</p>
                    </section>
                @endif
                @if ($jenis->kategori->karakteristik)
                    <section>
                        <h2 class="font-extrabold text-slate-900">Karakteristik</h2>
                        <p class="mt-2 whitespace-pre-line leading-7 text-slate-600">{{ $jenis->kategori->karakteristik }}</p>
                    </section>
                @endif
                @if ($jenis->kategori->cara_penanganan)
                    <section>
                        <h2 class="font-extrabold text-slate-900">Cara pembuangan dan penanganan</h2>
                        <p class="mt-2 whitespace-pre-line leading-7 text-slate-700">{{ $jenis->kategori->cara_penanganan }}</p>
                    </section>
                @else
                    <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900" role="status">Informasi cara penanganan belum tersedia.</p>
                @endif
            </div>
        </article>
    </div>
@endsection
