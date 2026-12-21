@extends('layouts.app')

@section('judul')
{{ $kategori?->nama_kategori ?? 'Detail kategori' }} - Panduan PilahKu
@endsection
@section('halaman', 'Panduan Pemilahan')
@section('lebar', 'max-w-7xl')

@section('isi')
<div>
    <nav class="mb-6 flex flex-wrap items-center gap-2 text-sm text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('panduan.index') }}" class="hover:text-emerald-700">Panduan Pemilahan</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('panduan.index') }}" class="hover:text-emerald-700">Kategori</a>
        @if ($kategori)
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-800" aria-current="page">{{ $kategori->nama_kategori }}</span>
        @endif
    </nav>

    @if (!empty($databaseError) && $databaseError)
        <section class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-rose-900" role="alert">
            <h1 class="font-bold">Detail panduan belum dapat dimuat</h1>
            <p class="mt-1 text-sm">Ada kendala koneksi ke database. Silakan coba beberapa saat lagi.</p>
            <a href="{{ route('panduan.index') }}" class="mt-4 inline-flex font-semibold underline">Kembali ke daftar kategori</a>
        </section>
    @elseif (! $kategori)
        <section class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm" role="status">
            <h1 class="text-2xl font-extrabold text-slate-900">Kategori tidak ditemukan</h1>
            <p class="mt-2 text-slate-600">Kategori ini tidak tersedia atau sudah tidak aktif.</p>
            <a href="{{ route('panduan.index') }}" class="mt-5 inline-flex rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">Kembali ke daftar kategori</a>
        </section>
    @else
        @php
            $warnaLabel = $kategori->warna_label ?? '';
            $warnaHex = preg_match('/^#[0-9a-fA-F]{6}$/', $warnaLabel) ? $warnaLabel : match ($warnaLabel) {
                'bg-blue-500' => '#0284c7',
                'bg-amber-500' => '#d97706',
                'bg-orange-500' => '#ea580c',
                'bg-purple-500' => '#9333ea',
                'bg-rose-500' => '#e11d48',
                default => '#059669',
            };
            $karakteristikSampah = collect(preg_split('/[,;\n]+/', $kategori->karakteristik ?? ''))
                ->map(fn ($item) => trim($item))
                ->filter()
                ->values();
            // Contoh sampah = "Jenis Sampah" yang dikelola Admin di Kelola Kategori (juga dipakai pencarian Panduan).
            // Bila belum ada, pakai isian teks karakteristik seperti sebelumnya.
            $jenisDiterima = $kategori->jenisSampah()->where('diterima', true)->orderBy('nama_jenis')->pluck('nama_jenis');
            $contohSampah = $jenisDiterima->isNotEmpty() ? $jenisDiterima : $karakteristikSampah;
        @endphp

        <article class="overflow-hidden rounded-3xl border border-[#dce8e0] bg-white shadow-sm">
            <div class="flex flex-col gap-6 border-l-[8px] p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8" style="border-left-color: {{ $warnaHex }}">
                <div class="flex min-w-0 items-center gap-5">
                    <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full text-2xl font-extrabold text-white sm:h-20 sm:w-20" style="background-color: {{ $warnaHex }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($kategori->nama_kategori, 0, 1)) }}</span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-extrabold tracking-tight text-[#173b2d] sm:text-3xl">Sampah {{ $kategori->nama_kategori }}</h1>
                            @if ($kategori->kode)
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Kode {{ $kategori->kode }}</span>
                            @endif
                        </div>
                        <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">{{ $kategori->deskripsi ?: 'Informasi kategori sampah dan panduan pemilahannya.' }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-emerald-800">Warna label: <span class="ml-1 inline-block h-2.5 w-2.5 rounded-full align-middle" style="background-color: {{ $warnaHex }}"></span></span>
                            <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-emerald-800">Kategori tersedia</span>
                        </div>
                    </div>
                </div>
                <a href="{{ route('panduan.index') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Kembali ke kategori</a>
            </div>
        </article>

        <div class="mt-5 grid gap-5 lg:grid-cols-[1.7fr_0.85fr]">
            <div class="space-y-5">
                <section class="rounded-2xl border border-[#dce8e0] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="contohTitle">
                    <h2 id="contohTitle" class="text-base font-extrabold text-[#173b2d]">Contoh Sampah {{ $kategori->nama_kategori }}</h2>
                    @if ($contohSampah->isNotEmpty())
                        <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                            @foreach ($contohSampah as $contoh)
                                <li class="flex min-h-24 items-center gap-3 rounded-xl bg-[#f3f7f4] p-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold text-white" style="background-color: {{ $warnaHex }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($contoh, 0, 1)) }}</span>
                                    <span class="text-sm font-semibold text-slate-700">{{ $contoh }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-sm text-slate-500">Contoh sampah untuk kategori ini belum tersedia.</p>
                    @endif
                </section>

                <section class="rounded-2xl border border-[#dce8e0] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="penangananTitle">
                    <h2 id="penangananTitle" class="text-base font-extrabold text-[#173b2d]">Cara Penanganan</h2>
                    @if ($panduan->isNotEmpty())
                        <div class="mt-4 space-y-5">
                            @foreach ($panduan as $item)
                                <div class="border-t border-slate-100 pt-4 first:border-0 first:pt-0">
                                    <h3 class="font-bold text-slate-800">{{ $item->judul }}</h3>
                                    @if ($item->ringkasan)
                                        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $item->ringkasan }}</p>
                                    @endif
                                    <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $item->langkah_pemilahan }}</div>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($kategori->cara_penanganan)
                        <div class="mt-3 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $kategori->cara_penanganan }}</div>
                    @else
                        <div class="mt-4 rounded-xl bg-amber-50 p-4 text-amber-900" role="status">
                            <h3 class="font-bold">Instruksi detail belum tersedia</h3>
                            <p class="mt-1 text-sm">Informasi pemilahan untuk kategori ini belum ditambahkan.</p>
                        </div>
                    @endif
                </section>
            </div>

            <aside class="space-y-5">
                <section class="rounded-2xl border border-[#dce8e0] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="karakteristikTitle">
                    <h2 id="karakteristikTitle" class="text-base font-extrabold text-[#173b2d]">Karakteristik</h2>
                    @if ($karakteristikSampah->isNotEmpty())
                        <ul class="mt-3 space-y-2.5 text-sm leading-6 text-slate-600">
                            @foreach ($karakteristikSampah as $karakteristik)
                                <li class="flex gap-2"><span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full" style="background-color: {{ $warnaHex }}" aria-hidden="true"></span><span>{{ $karakteristik }}</span></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-3 text-sm leading-6 text-slate-500">Karakteristik kategori ini belum tersedia.</p>
                    @endif
                </section>

                <section class="rounded-2xl border border-[#dce8e0] bg-white p-5 shadow-sm sm:p-6" aria-labelledby="deskripsiTitle">
                    <h2 id="deskripsiTitle" class="text-base font-extrabold text-[#173b2d]">Tentang {{ $kategori->nama_kategori }}</h2>
                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $kategori->deskripsi ?: 'Deskripsi kategori ini belum tersedia.' }}</p>
                </section>

                @if (!empty($panduanTableError) && $panduanTableError)
                    <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">Detail kategori tetap ditampilkan. Panduan tambahan belum dapat dimuat.</p>
                @endif
            </aside>
        </div>
    @endif
</div>
@endsection
