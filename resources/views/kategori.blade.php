@extends('layouts.app')

@section('judul', 'Kelola Kategori Sampah')
@section('halaman', 'Kelola Kategori')
@section('lebar', 'max-w-7xl')

@push('gaya')
<style>[x-cloak] { display: none !important; }</style>
@endpush

@section('isi')
<div class="space-y-6" x-data="{
    isEdit: false,
    id_kategori: null,
    nama_kategori: '',
    kode: '',
    warna_label: 'bg-emerald-500',
    deskripsi: '',
    karakteristik: '',
    jenis_sampah: '',
    cara_penanganan: '',
    detailKategori: null,
    konfirmasiNonaktifkan: null,

    resetForm() {
        this.isEdit = false;
        this.id_kategori = null;
        this.nama_kategori = '';
        this.kode = '';
        this.warna_label = 'bg-emerald-500';
        this.deskripsi = '';
        this.karakteristik = '';
        this.jenis_sampah = '';
        this.cara_penanganan = '';
    },

    editKategori(k) {
        this.isEdit = true;
        this.id_kategori = k.id_kategori;
        this.nama_kategori = k.nama_kategori;
        this.kode = k.kode;
        this.warna_label = k.warna_label || 'bg-emerald-500';
        this.deskripsi = k.deskripsi || '';
        this.karakteristik = k.karakteristik || '';
        this.jenis_sampah = (k.jenis_sampah || []).map(jenis => jenis.nama_jenis).join(', ');
        this.cara_penanganan = k.cara_penanganan || '';
        document.getElementById('formKategoriPanel').scrollIntoView({behavior: 'smooth'});
    }
}">

    {{-- Notifikasi Flash Message --}}
    {{-- Notifikasi berhasil ditampilkan layout utama (hilang sendiri setelah 5 detik). --}}

    @if ($errors->any())
        <div role="alert" class="rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800">
            <p class="font-semibold">Data belum tersimpan. Periksa kembali:</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Kelola Kategori Sampah</h1>
            <p class="mt-0.5 text-sm text-slate-500">Untuk menambahkan jenis ke kategori yang ada, pilih Edit. Nama kategori dan kode harus unik.</p>
        </div>
        <button type="button" @click="resetForm(); document.getElementById('formKategoriPanel').scrollIntoView({behavior: 'smooth'})"
                class="inline-flex items-center gap-1.5 rounded-xl bg-[#1fa959] hover:bg-[#188e4a] px-4 py-2 text-sm font-semibold text-white transition shadow-sm shrink-0">
            <span>+</span>
            <span>Tambah Kategori</span>
        </button>
    </div>

    {{-- Main Grid: Table Left, Edit Panel Right --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Left Table (7 Cols) --}}
        <div class="lg:col-span-7 rounded-2xl bg-white border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="flex items-center gap-3 overflow-x-auto border-b border-slate-100 px-4 py-3">
                <p class="shrink-0 text-xs font-semibold text-slate-600">Tampilkan kategori</p>
                <div class="ml-auto flex shrink-0 flex-nowrap gap-2" role="group" aria-label="Filter status kategori">
                    <button type="button" data-status-filter="semua" aria-pressed="true"
                            class="whitespace-nowrap rounded-full border border-emerald-600 bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition">
                        Semua <span class="ml-1 opacity-80">{{ $kategoris->count() }}</span>
                    </button>
                    <button type="button" data-status-filter="aktif" aria-pressed="false"
                            class="whitespace-nowrap rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                        Aktif <span class="ml-1 opacity-80">{{ $kategoris->where('status', 'aktif')->count() }}</span>
                    </button>
                    <button type="button" data-status-filter="nonaktif" aria-pressed="false"
                            class="whitespace-nowrap rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50">
                        Nonaktif <span class="ml-1 opacity-80">{{ $kategoris->where('status', 'nonaktif')->count() }}</span>
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="text-[11px] font-bold uppercase tracking-wider text-slate-400 bg-slate-50/50 border-b border-slate-100">
                            <th class="px-4 py-3.5">Kategori</th>
                            <th class="px-4 py-3.5">Kode</th>
                            <th class="hidden px-4 py-3.5 2xl:table-cell">Deskripsi</th>
                            <th class="hidden px-4 py-3.5 2xl:table-cell">Cara Penanganan</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse ($kategoris as $k)
                            <tr data-kategori-status="{{ $k->status }}" class="hover:bg-slate-50/50 transition">
                                <td class="px-4 py-4 font-semibold text-slate-800">
                                    <div class="flex items-start gap-2">
                                        <span class="mt-1 h-3 w-3 shrink-0 rounded-full {{ $k->warna_label ?? 'bg-emerald-500' }}"></span>
                                        <div>
                                            <div>{{ $k->nama_kategori }}</div>
                                            @if ($k->jenisSampah->isNotEmpty())
                                                <p class="mt-1 whitespace-normal text-[11px] font-normal text-slate-500">
                                                    {{ $k->jenisSampah->where('diterima', true)->pluck('nama_jenis')->join(', ') }}
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4 font-mono font-semibold text-slate-500">
                                    {{ $k->kode }}
                                </td>
                                <td class="hidden px-4 py-4 text-slate-600 2xl:table-cell">{{ $k->deskripsi ?: '-' }}</td>
                                <td class="hidden px-4 py-4 text-slate-600 2xl:table-cell">{{ $k->cara_penanganan ?: '-' }}</td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    @if ($k->status === 'aktif')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-bold text-emerald-700">
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 border border-slate-200 px-2 py-0.5 text-[11px] font-bold text-slate-500">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-right whitespace-nowrap space-x-2">
                                    <button type="button" @click="detailKategori = JSON.parse($event.currentTarget.dataset.kategori)" data-kategori="{{ $k->toJson() }}" class="text-xs font-semibold text-slate-700 hover:text-emerald-700">
                                        Detail
                                    </button>
                                    <button type="button" @click="editKategori(JSON.parse($event.currentTarget.dataset.kategori))" data-kategori="{{ $k->toJson() }}" class="text-xs font-semibold text-slate-700 hover:text-emerald-700">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('kategori.toggle', $k->id_kategori) }}" class="inline">
                                        @csrf
                                        @if ($k->status === 'aktif')
                                            <button type="button" @click="konfirmasiNonaktifkan = $event.currentTarget.closest('form')" class="text-xs font-semibold text-rose-600 hover:text-rose-700">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">
                                                Aktifkan
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-400 text-xs">
                                    Belum ada kategori sampah.
                                </td>
                            </tr>
                        @endforelse
                        <tr data-filter-empty hidden>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada kategori dengan status ini.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right Form Panel (Dynamic Add/Edit) (5 Cols) --}}
        <div id="formKategoriPanel" class="lg:col-span-5 rounded-2xl bg-white border border-slate-200/80 p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-sm font-bold text-slate-900" x-text="isEdit ? 'Edit Kategori: ' + nama_kategori : 'Tambah Kategori Baru'"></h3>
                <button type="button" @click="resetForm()" aria-label="Tutup" class="text-slate-400 hover:text-slate-600 text-sm">Tutup</button>
            </div>

            <form method="POST" :action="isEdit ? '{{ url('kategori') }}/' + id_kategori : '{{ route('kategori.store') }}'" class="space-y-4 text-xs">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                {{-- Nama Kategori --}}
                <div class="space-y-1">
                    <label class="font-bold text-slate-700">Nama Kategori <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_kategori" x-model="nama_kategori" required
                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:outline-none focus:border-emerald-500" placeholder="Contoh: Plastik">
                </div>

                {{-- Kode & Warna Label --}}
                <div class="grid grid-cols-2 gap-3 items-center">
                    <div class="space-y-1">
                        <label class="font-bold text-slate-700">Kode <span class="text-rose-500">*</span></label>
                        <input type="text" name="kode" x-model="kode" required
                               class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-500" placeholder="PLS">
                    </div>
                    <div class="space-y-1">
                        <label class="font-bold text-slate-700">Warna Label</label>
                        <div class="flex items-center gap-1.5 pt-1">
                            <template x-for="color in ['bg-emerald-500', 'bg-blue-500', 'bg-amber-500', 'bg-orange-500', 'bg-purple-500', 'bg-rose-500']">
                                <span @click="warna_label = color" 
                                    :class="[color, warna_label === color ? 'ring-2 ring-slate-900 scale-110' : 'ring-2 ring-transparent hover:ring-slate-400']"
                                    class="h-5 w-5 rounded-full cursor-pointer transition-all inline-block"></span>
                            </template>
                        </div>
                        <input type="hidden" name="warna_label" x-model="warna_label">
                    </div>
                </div>

                {{-- Deskripsi --}}
                <div class="space-y-1">
                    <label class="font-bold text-slate-700">Deskripsi</label>
                    <textarea name="deskripsi" x-model="deskripsi" rows="2"
                              class="w-full rounded-xl border border-slate-200 bg-white p-3 text-xs font-medium text-slate-800 focus:outline-none focus:border-emerald-500" placeholder="Deskripsi kategori..."></textarea>
                </div>

                <div class="space-y-1">
                    <label class="font-bold text-slate-700">Contoh Sampah</label>
                    <input type="text" name="karakteristik" x-model="karakteristik"
                           class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-800 focus:outline-none focus:border-emerald-500" placeholder="Contoh: Kulit buah, daun kering, sisa nasi">
                    <p class="text-[11px] text-slate-400">Contoh ringkas untuk kategori ini.</p>
                </div>

                <div class="space-y-1">
                    <label class="font-bold text-slate-700">Jenis Sampah</label>
                    <textarea name="jenis_sampah" x-model="jenis_sampah" rows="3"
                              class="w-full rounded-xl border border-slate-200 bg-white p-3 text-xs font-medium text-slate-800 focus:outline-none focus:border-emerald-500" placeholder="Kulit pisang, ampas kopi, daun kering"></textarea>
                    <p class="text-[11px] text-slate-400">Isi beberapa jenis, pisahkan dengan koma atau baris baru. Untuk kategori yang sudah ada, gunakan Edit.</p>
                </div>

                {{-- Cara Penanganan --}}
                <div class="space-y-1">
                    <label class="font-bold text-slate-700">Cara Penanganan</label>
                    <textarea name="cara_penanganan" x-model="cara_penanganan" rows="2"
                              class="w-full rounded-xl border border-slate-200 bg-white p-3 text-xs font-medium text-slate-800 focus:outline-none focus:border-emerald-500" placeholder="Cara penanganan..."></textarea>
                </div>

                {{-- Action Buttons --}}
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="resetForm()" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit" class="rounded-xl bg-[#1fa959] hover:bg-[#188e4a] px-4 py-2 text-xs font-semibold text-white transition shadow-sm">
                        Simpan Kategori
                    </button>
                </div>
            </form>
        </div>

    </div>

    <template x-teleport="body">
    <div x-cloak x-show="detailKategori" @keydown.escape.window="detailKategori = null"
         class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="detailKategoriTitle">
        <div @click.outside="detailKategori = null" style="max-height: 85vh;" class="my-auto flex w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-100 px-6 py-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Detail Kategori</p>
                    <h2 id="detailKategoriTitle" class="mt-1 text-lg font-bold text-slate-900" x-text="detailKategori?.nama_kategori"></h2>
                </div>
                <button type="button" @click="detailKategori = null" aria-label="Tutup detail" class="shrink-0 rounded-lg px-3 py-2 text-sm font-semibold text-slate-500 hover:bg-slate-100">Tutup</button>
            </div>
            <dl style="overflow-y: auto; min-height: 0;" class="space-y-4 px-6 py-5 text-sm">
                <div><dt class="font-semibold text-slate-600">Kode</dt><dd class="mt-1 text-slate-800" x-text="detailKategori?.kode || '-'"></dd></div>
                <div><dt class="font-semibold text-slate-600">Jenis Sampah</dt><dd class="mt-1 text-slate-800" x-text="(detailKategori?.jenis_sampah || []).filter(jenis => jenis.diterima).map(jenis => jenis.nama_jenis).join(', ') || '-'"></dd></div>
                <div><dt class="font-semibold text-slate-600">Deskripsi</dt><dd class="mt-1 whitespace-pre-line text-slate-800" x-text="detailKategori?.deskripsi || '-'"></dd></div>
                <div class="rounded-xl bg-slate-50 p-4"><dt class="font-semibold text-slate-700">Cara Penanganan</dt><dd class="mt-2 whitespace-pre-line break-words leading-6 text-slate-600" x-text="detailKategori?.cara_penanganan || '-'"></dd></div>
                <div><dt class="font-semibold text-slate-600">Status</dt><dd class="mt-1 text-slate-800" x-text="detailKategori?.status"></dd></div>
            </dl>
        </div>
    </div>
    </template>

    <div x-cloak x-show="konfirmasiNonaktifkan" @keydown.escape.window="konfirmasiNonaktifkan = null"
         class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/50 p-4"
         role="dialog" aria-modal="true" aria-labelledby="konfirmasiNonaktifkanTitle">
        <div @click.outside="konfirmasiNonaktifkan = null" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h2 id="konfirmasiNonaktifkanTitle" class="text-lg font-bold text-slate-900">Nonaktifkan Kategori</h2>
            <p class="mt-2 text-sm text-slate-600">Apakah kamu yakin ingin menonaktifkan kategori ini?</p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" @click="konfirmasiNonaktifkan = null" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="button" @click="konfirmasiNonaktifkan.requestSubmit(); konfirmasiNonaktifkan = null" class="rounded-xl bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Ya, Nonaktifkan</button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('skrip')
<script>
document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-status-filter]');
    if (!button) return;

    const group = button.closest('[aria-label="Filter status kategori"]');
    const table = group?.parentElement?.parentElement?.querySelector('table');
    if (!group || !table) return;

    const status = button.dataset.statusFilter;
    group.querySelectorAll('[data-status-filter]').forEach((filterButton) => {
        const selected = filterButton === button;
        filterButton.setAttribute('aria-pressed', selected ? 'true' : 'false');
        filterButton.classList.toggle('border-emerald-600', selected && status !== 'nonaktif');
        filterButton.classList.toggle('bg-emerald-600', selected && status !== 'nonaktif');
        filterButton.classList.toggle('border-slate-600', selected && status === 'nonaktif');
        filterButton.classList.toggle('bg-slate-600', selected && status === 'nonaktif');
        filterButton.classList.toggle('text-white', selected);
        filterButton.classList.toggle('border-slate-200', !selected);
        filterButton.classList.toggle('bg-white', !selected);
        filterButton.classList.toggle('text-slate-600', !selected);
    });

    let visibleCount = 0;
    table.querySelectorAll('tbody tr[data-kategori-status]').forEach((row) => {
        const visible = status === 'semua' || row.dataset.kategoriStatus === status;
        row.hidden = !visible;
        if (visible) visibleCount++;
    });
    const emptyRow = table.querySelector('[data-filter-empty]');
    if (emptyRow) emptyRow.hidden = status === 'semua' || visibleCount > 0;
});
</script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
@endpush
