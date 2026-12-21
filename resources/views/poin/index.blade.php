{{-- PBI-17: saldo, ringkasan, tren perolehan, transaksi terbaru, dan aturan aktif. --}}
@extends('layouts.app')

@section('judul', 'Poin Saya · PilahKu')
@section('halaman', 'Poin Saya')

@section('isi')
@php
    $maksimumGrafik = max(1, (int) $grafikMingguan->max('poin'));
    $formatPoin = fn (int $jumlah) => number_format($jumlah, 0, ',', '.');
@endphp

<div class="space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-[#16A34A]">Reward Point</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-[#0B2E1D] sm:text-[28px]">Poin Saya</h1>
            <p class="mt-1 text-sm text-[#6B7A72]">Pantau saldo dan poin dari aktivitas pemilahanmu.</p>
        </div>
        <a href="{{ route('aktivitas.index') }}" class="inline-flex h-10 items-center gap-2 rounded-lg border border-[#DCE5E0] bg-white px-4 text-sm font-semibold text-[#0F2A1C] shadow-sm transition hover:bg-[#F5F7F6]">
            @include('partials.ikon', ['n' => 'daftar', 'c' => 'h-4 w-4'])
            Aktivitas Saya
        </a>
    </header>

    <section aria-label="Saldo reward point" class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#0E3A25] via-[#116533] to-[#16A34A] p-6 text-white shadow-sm sm:p-8">
        <div class="pointer-events-none absolute -right-10 -top-16 h-56 w-56 rounded-full border-[30px] border-white/5"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="text-sm font-medium text-emerald-100">Saldo reward point</p>
                <p class="mt-2 flex items-baseline gap-2"><span class="text-4xl font-bold tracking-tight tabular-nums sm:text-5xl">{{ $formatPoin($saldoPoin) }}</span><span class="text-sm font-semibold text-emerald-100">poin</span></p>
                <p class="mt-3 text-xs text-emerald-100/80">Dihitung dari {{ number_format($jumlahTransaksi, 0, ',', '.') }} transaksi · diperbarui {{ $diperbarui->format('d/m/Y H:i') }}</p>
            </div>
            <span class="grid h-14 w-14 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/20">
                @include('partials.ikon', ['n' => 'koin', 'c' => 'h-7 w-7'])
            </span>
        </div>
    </section>

    <section aria-label="Ringkasan bulan berjalan" class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
        <article class="rounded-xl border border-[#E4EBE7] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
            <p class="text-[13px] font-medium text-[#6B7A72]">Poin masuk · {{ $bulanIni }}</p>
            <p class="mt-3 text-2xl font-semibold tabular-nums text-[#15803D]">+{{ $formatPoin($ringkasan['poinMasuk']) }}</p>
        </article>
        <article class="rounded-xl border border-[#E4EBE7] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
            <p class="text-[13px] font-medium text-[#6B7A72]">Koreksi · {{ $bulanIni }}</p>
            <p class="mt-3 text-2xl font-semibold tabular-nums text-[#B45309]">−{{ $formatPoin($ringkasan['koreksi']) }}</p>
        </article>
        <article class="rounded-xl border border-[#E4EBE7] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]">
            <p class="text-[13px] font-medium text-[#6B7A72]">Aktivitas terverifikasi · {{ $bulanIni }}</p>
            <p class="mt-3 text-2xl font-semibold tabular-nums text-[#0B2E1D]">{{ $formatPoin($ringkasan['aktivitasTerverifikasi']) }}</p>
        </article>
    </section>

    <section class="rounded-xl border border-[#E4EBE7] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)] sm:p-6" aria-labelledby="grafik-poin-heading">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 id="grafik-poin-heading" class="text-base font-semibold text-[#0B2E1D]">Poin masuk per minggu</h2>
                <p class="mt-1 text-xs text-[#6B7A72]">Delapan minggu terakhir</p>
            </div>
            <span class="rounded-full bg-[#E8F7EE] px-2.5 py-1 text-xs font-semibold text-[#15803D]">Perolehan</span>
        </div>
        <div class="mt-6 grid h-44 grid-cols-8 items-end gap-2 border-b border-[#E4EBE7] px-1 sm:gap-4">
            @foreach ($grafikMingguan as $minggu)
                @php
                    $tinggiBatang = $minggu['poin'] > 0 ? max(8, (int) round(($minggu['poin'] / $maksimumGrafik) * 100)) : 3;
                @endphp
                <div class="flex h-full min-w-0 flex-col items-center justify-end gap-2" title="{{ $formatPoin($minggu['poin']) }} poin">
                    <span class="text-[10px] font-medium tabular-nums text-[#6B7A72]">{{ $minggu['poin'] > 0 ? $formatPoin($minggu['poin']) : '' }}</span>
                    <div class="flex h-28 w-full items-end justify-center">
                        <div class="w-full max-w-10 rounded-t-md {{ $minggu['poin'] > 0 ? 'bg-[#22C55E]' : 'bg-[#E4EBE7]' }}" style="height: {{ $tinggiBatang }}%"></div>
                    </div>
                    <span class="pb-2 text-[10px] text-[#6B7A72] sm:text-xs">{{ $minggu['label'] }}</span>
                </div>
            @endforeach
        </div>
        @if ($maksimumGrafik === 1 && $grafikMingguan->every(fn (array $minggu): bool => $minggu['poin'] === 0))
            <p class="mt-4 text-center text-xs text-[#7B8981]">Belum ada poin masuk dalam delapan minggu terakhir.</p>
        @endif
        <p class="mt-3 text-right text-[11px] text-[#8A9890]">Tanggal mulai minggu · {{ now()->format('d/m/Y') }}</p>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <section class="overflow-hidden rounded-xl border border-[#E4EBE7] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)]" aria-labelledby="transaksi-terbaru-heading">
            <div class="flex items-center justify-between gap-3 border-b border-[#EEF2F0] px-5 py-4">
                <div>
                    <h2 id="transaksi-terbaru-heading" class="text-base font-semibold text-[#0B2E1D]">Transaksi terbaru</h2>
                    <p class="mt-0.5 text-xs text-[#6B7A72]">Empat transaksi poin terakhir</p>
                </div>
                <a href="{{ route('poin.riwayat') }}" class="text-xs font-semibold text-[#15803D] hover:underline">Lihat semua riwayat</a>
            </div>
            @forelse ($transaksiTerbaru as $transaksi)
                @php
                    $perolehan = $transaksi->jenis === 'Perolehan';
                    $judulTransaksi = $transaksi->aktivitas?->kategori?->nama_kategori
                        ? 'Pemilahan '.$transaksi->aktivitas->kategori->nama_kategori
                        : ($transaksi->aturan?->nama_aturan ?? $transaksi->keterangan ?? $transaksi->jenis);
                @endphp
                <article class="flex items-center justify-between gap-4 border-b border-[#F0F3F1] px-5 py-4 last:border-0">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg {{ $perolehan ? 'bg-[#E8F7EE] text-[#15803D]' : 'bg-[#FFF7ED] text-[#B45309]' }}">
                            @include('partials.ikon', ['n' => $perolehan ? 'koin' : 'peringatan', 'c' => 'h-4 w-4'])
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-[#0F2A1C]">{{ $judulTransaksi }}</p>
                            <p class="mt-0.5 text-xs text-[#7B8981]">{{ $transaksi->tanggal?->format('d/m/Y · H:i') }} · {{ $transaksi->jenis }}</p>
                        </div>
                    </div>
                    <p class="shrink-0 text-sm font-bold tabular-nums {{ $perolehan ? 'text-[#15803D]' : 'text-[#B45309]' }}">{{ $perolehan ? '+' : '−' }}{{ $formatPoin(abs((int) $transaksi->jumlah_poin)) }} poin</p>
                </article>
            @empty
                <div class="px-5 py-10 text-center">
                    <p class="text-sm font-medium text-[#4B5B53]">Belum ada poin</p>
                    <p class="mt-1 text-xs text-[#7B8981]">Poin akan tercatat setelah aktivitasmu terverifikasi.</p>
                </div>
            @endforelse
            <div class="border-t border-[#EEF2F0] px-5 py-4">
                <a href="{{ route('poin.riwayat') }}" class="inline-flex h-10 items-center justify-center rounded-lg bg-[#16A34A] px-4 text-sm font-semibold text-white hover:bg-[#15803D]">Riwayat Transaksi</a>
            </div>
        </section>

        <section class="rounded-xl border border-[#E4EBE7] bg-white p-5 shadow-[0_1px_2px_rgba(16,24,40,0.04)]" aria-labelledby="aturan-poin-heading">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="aturan-poin-heading" class="text-base font-semibold text-[#0B2E1D]">Cara mendapatkan poin</h2>
                    <p class="mt-1 text-xs text-[#6B7A72]">Aturan reward yang sedang berlaku</p>
                </div>
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-[#E8F7EE] text-[#15803D]">@include('partials.ikon', ['n' => 'koin', 'c' => 'h-4 w-4'])</span>
            </div>
            @forelse ($aturanAktif as $aturan)
                @php $bertambah = $aturan->jenis_aturan === 'Penambahan'; @endphp
                <article class="mt-4 rounded-lg border border-[#EEF2F0] p-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-[#0F2A1C]">{{ $aturan->nama_aturan }}</p>
                            <p class="mt-1 text-xs text-[#6B7A72]">{{ $aturan->kategori?->nama_kategori ?? 'Semua kategori' }} · {{ $aturan->satuan }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-1 text-xs font-bold {{ $bertambah ? 'bg-[#E8F7EE] text-[#15803D]' : 'bg-[#FFF7ED] text-[#B45309]' }}">{{ $bertambah ? '+' : '−' }}{{ $formatPoin(abs((int) $aturan->poin_per_satuan)) }}</span>
                    </div>
                    @if ($aturan->syarat)
                        <p class="mt-2 text-[11px] leading-relaxed text-[#7B8981]">{{ collect($aturan->syarat)->map(fn ($syarat) => str_replace('_', ' ', $syarat))->join(' · ') }}</p>
                    @endif
                </article>
            @empty
                <p class="mt-5 rounded-lg bg-[#F5F7F6] px-4 py-5 text-center text-sm text-[#6B7A72]">Belum ada aturan reward aktif.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
