@extends('layouts.app')

@section('judul', 'Riwayat Poin · PilahKu')
@section('halaman', 'Riwayat Poin')

@section('isi')
@php
    $tombol = 'inline-flex h-10 items-center justify-center rounded-lg px-4 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-[#16A34A]/25';
    $input = 'h-10 w-full rounded-lg border border-[#DCE5E0] bg-white px-3 text-sm text-[#0F2A1C] shadow-sm outline-none focus:border-[#16A34A] focus:ring-4 focus:ring-[#16A34A]/10';
@endphp

<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="text-xs font-semibold tracking-wide text-[#16A34A] uppercase">Reward Point</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0B2E1D] sm:text-[28px]">Riwayat Poin</h1>
        <p class="mt-1 text-sm text-[#6B7A72]">Lihat poin yang kamu peroleh dan gunakan.</p>
    </div>
    {{-- PBI-17: kembali ke halaman saldo poin. --}}
    <a href="{{ route('poin.index') }}" class="{{ $tombol }} border border-[#DCE5E0] bg-white text-[#0F2A1C] hover:bg-[#F5F7F6]">Saldo Poin</a>
</div>

<section class="mt-7 grid gap-3 sm:grid-cols-3 sm:gap-4" aria-label="Ringkasan poin">
    <article class="rounded-xl border border-[#BBF7D0] bg-gradient-to-br from-[#F0FDF4] to-white p-5 shadow-sm">
        <p class="text-sm font-medium text-[#4B5B53]">Saldo poin</p>
        <p class="mt-3 text-3xl font-semibold tracking-tight text-[#0B2E1D] tabular-nums">{{ number_format($ringkasan['saldo'], 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-[#6B7A72]">poin tersedia</p>
    </article>
    <article class="rounded-xl border border-[#E4EBE7] bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-[#6B7A72]">Total diperoleh</p>
        <p class="mt-3 text-3xl font-semibold tracking-tight text-[#15803D] tabular-nums">{{ number_format($ringkasan['diperoleh'], 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-[#6B7A72]">poin dari aktivitas</p>
    </article>
    <article class="rounded-xl border border-[#E4EBE7] bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-[#6B7A72]">Total digunakan</p>
        <p class="mt-3 text-3xl font-semibold tracking-tight text-[#B45309] tabular-nums">{{ number_format($ringkasan['digunakan'], 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-[#6B7A72]">poin untuk penukaran</p>
    </article>
</section>

<section class="mt-6 overflow-hidden rounded-xl border border-[#E4EBE7] bg-white shadow-sm" aria-labelledby="daftar-transaksi">
    <div class="border-b border-[#EEF2F0] px-4 py-4 sm:px-5">
        <h2 id="daftar-transaksi" class="text-base font-semibold text-[#0B2E1D]">Semua transaksi</h2>
        <p class="mt-1 text-sm text-[#6B7A72]">Transaksi terbaru ditampilkan lebih dahulu.</p>
    </div>

    <form method="GET" action="{{ route('poin.riwayat') }}" class="grid gap-3 border-b border-[#EEF2F0] bg-[#FAFCFB] p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-[1fr_1fr_1fr_auto] lg:items-end" aria-label="Filter transaksi poin">
        <label>
            <span class="mb-1.5 block text-xs font-medium text-[#4B5B53]">Dari tanggal</span>
            <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="{{ $input }}">
        </label>
        <label>
            <span class="mb-1.5 block text-xs font-medium text-[#4B5B53]">Sampai tanggal</span>
            <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="{{ $input }}">
        </label>
        <label>
            <span class="mb-1.5 block text-xs font-medium text-[#4B5B53]">Jenis transaksi</span>
            <select name="jenis" class="{{ $input }}">
                <option value="">Semua jenis</option>
                @foreach ($jenisTransaksi as $jenis)
                    <option value="{{ $jenis }}" @selected(($filter['jenis'] ?? '') === $jenis)>{{ $jenis }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
            <button type="submit" class="{{ $tombol }} flex-1 bg-[#16A34A] text-white hover:bg-[#15803D] lg:flex-none">Terapkan</button>
            @if (collect($filter)->filter(fn ($value) => filled($value))->isNotEmpty())
                <a href="{{ route('poin.riwayat') }}" class="{{ $tombol }} border border-[#DCE5E0] bg-white text-[#0F2A1C] hover:bg-[#F5F7F6]">Reset</a>
            @endif
        </div>
    </form>

    @if ($transaksi->isEmpty())
        <div class="px-6 py-16 text-center">
            <div class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-[#E8F7EE] text-[#16A34A] ring-8 ring-[#F3FAF6]">
                @include('partials.ikon', ['n' => 'koin', 'c' => 'h-6 w-6'])
            </div>
            <h3 class="mt-5 text-base font-semibold text-[#0B2E1D]">Belum ada transaksi poin</h3>
            <p class="mx-auto mt-1 max-w-sm text-sm text-[#6B7A72]">Transaksi poin dari aktivitas dan penukaran akan muncul di sini.</p>
            @if (collect($filter)->filter(fn ($value) => filled($value))->isNotEmpty())
                <a href="{{ route('poin.riwayat') }}" class="{{ $tombol }} mt-5 border border-[#DCE5E0] bg-white text-[#0F2A1C] hover:bg-[#F5F7F6]">Hapus filter</a>
            @endif
        </div>
    @else
        <div class="hidden md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#EEF2F0] bg-white text-xs font-medium text-[#6B7A72]">
                    <tr>
                        <th scope="col" class="px-5 py-3">Tanggal &amp; waktu</th>
                        <th scope="col" class="px-5 py-3">Jenis</th>
                        <th scope="col" class="px-5 py-3">Aturan reward / keterangan</th>
                        <th scope="col" class="px-5 py-3 text-right">Perubahan poin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EEF2F0]">
                    @foreach ($transaksi as $item)
                        @php $perolehan = strtolower($item->jenis) === 'perolehan'; @endphp
                        <tr class="hover:bg-[#F7FAF8]">
                            <td class="whitespace-nowrap px-5 py-4 text-[#4B5B53] tabular-nums">{{ $item->tanggal->locale('id')->translatedFormat('d M Y, H:i') }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $perolehan ? 'bg-[#E8F7EE] text-[#15803D]' : 'bg-[#FEF3C7] text-[#92400E]' }}">{{ $item->jenis }}</span>
                            </td>
                            <td class="px-5 py-4 text-[#4B5B53]">
                                @if ($item->aturan)
                                    <span class="block font-medium text-[#0F2A1C]">{{ $item->aturan->nama_aturan }}</span>
                                @endif
                                <span>{{ $item->keterangan ?: '—' }}</span>
                            </td>
                            <td class="px-5 py-4 text-right font-semibold tabular-nums {{ $perolehan ? 'text-[#15803D]' : 'text-[#B45309]' }}">{{ $perolehan ? '+' : '−' }}{{ number_format(abs($item->jumlah_poin), 0, ',', '.') }} poin</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="divide-y divide-[#EEF2F0] md:hidden">
            @foreach ($transaksi as $item)
                @php $perolehan = strtolower($item->jenis) === 'perolehan'; @endphp
                <li class="px-4 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-[#0B2E1D]">{{ $item->keterangan ?: $item->jenis }}</p>
                            @if ($item->aturan)
                                <p class="mt-1 text-xs font-medium text-[#15803D]">Aturan: {{ $item->aturan->nama_aturan }}</p>
                            @endif
                            <p class="mt-1 text-xs text-[#6B7A72] tabular-nums">{{ $item->tanggal->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                        <p class="shrink-0 text-sm font-semibold tabular-nums {{ $perolehan ? 'text-[#15803D]' : 'text-[#B45309]' }}">{{ $perolehan ? '+' : '−' }}{{ number_format(abs($item->jumlah_poin), 0, ',', '.') }}</p>
                    </div>
                    <span class="mt-3 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $perolehan ? 'bg-[#E8F7EE] text-[#15803D]' : 'bg-[#FEF3C7] text-[#92400E]' }}">{{ $item->jenis }}</span>
                </li>
            @endforeach
        </ul>

        @if ($transaksi->hasPages())
            <div class="border-t border-[#EEF2F0] px-4 py-3 sm:px-5">{{ $transaksi->links() }}</div>
        @endif
    @endif
</section>
@endsection
