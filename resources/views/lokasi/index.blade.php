@extends('layouts.app')

@section('judul', 'Peta Tempat Sampah')
@section('halaman', 'Peta Tempat Sampah')
@section('lebar', 'max-w-[1600px]')

@section('isi')
<div class="space-y-6" id="peta-halaman"
     data-endpoint="{{ route('peta.data') }}"
     data-selected-category="{{ $selectedCategory ?? '' }}">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-medium text-emerald-700">Temukan tempat sampah di sekitar kampus</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-[#123524]">Peta Tempat Sampah</h1>
            <p class="mt-1 text-sm text-slate-500">Pilih titik pada peta atau daftar untuk melihat informasi lokasi.</p>
        </div>
        <div class="text-sm text-slate-500" aria-live="polite"><span id="jumlah-lokasi" class="font-semibold text-slate-700">0</span> lokasi ditemukan</div>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <label for="cari-lokasi" class="mb-2 block text-sm font-semibold text-slate-700">Cari lokasi</label>
        <div class="relative">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
            <input id="cari-lokasi" type="search" placeholder="Cari nama lokasi atau kode titik..." autocomplete="off"
                   class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-emerald-600 focus:bg-white focus:ring-2 focus:ring-emerald-100">
        </div>
        <div class="mt-4">
            <p class="mb-2 text-sm font-semibold text-slate-700">Kategori sampah</p>
            <div id="filter-kategori" class="flex flex-wrap gap-2">
                <button type="button" data-category="" class="filter-chip rounded-full border px-4 py-2 text-sm font-medium transition">Semua</button>
                @foreach ($kategori as $item)
                    <button type="button" data-category="{{ $item->id_kategori }}" class="filter-chip rounded-full border px-4 py-2 text-sm font-medium transition">{{ $item->nama_kategori }}</button>
                @endforeach
            </div>
        </div>
    </section>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.7fr)_minmax(320px,0.8fr)]">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <h2 class="font-semibold text-slate-800">Peta lokasi</h2>
                <span class="text-xs text-slate-500">OpenStreetMap</span>
            </div>
            <div id="peta-lokasi" class="z-0 h-[420px] w-full sm:h-[540px]" role="application" aria-label="Peta lokasi tempat sampah"></div>
            <div class="border-t border-slate-100 px-4 py-3">
                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Keterangan warna</p>
                <div id="legenda-kategori" class="flex flex-wrap gap-x-4 gap-y-2">
                    @foreach ($kategori as $item)
                        <span class="inline-flex items-center gap-2 text-xs text-slate-600"><span class="h-3 w-3 rounded-full border border-black/10" style="background-color: {{ preg_match('/^#[0-9a-fA-F]{6}$/', $item->warna_label ?? '') ? $item->warna_label : '#64748b' }}"></span>{{ $item->nama_kategori }}</span>
                    @endforeach
                    <span class="inline-flex items-center gap-2 text-xs text-slate-600"><span class="h-3 w-3 rounded-full bg-violet-600"></span>Lebih dari satu kategori</span>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-4 py-4">
                <h2 class="font-semibold text-slate-800">Daftar lokasi</h2>
                <p class="mt-1 text-xs text-slate-500">Pilih lokasi untuk memusatkan peta.</p>
            </div>
            <div id="daftar-lokasi" class="max-h-[540px] space-y-2 overflow-y-auto p-3" aria-live="polite">
                <p class="p-4 text-center text-sm text-slate-500">Memuat lokasi...</p>
            </div>
        </section>
    </div>
    <div id="status-gagal" class="hidden rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span>Lokasi gagal dimuat. Periksa koneksi lalu coba lagi.</span>
            <button id="muat-ulang" type="button" class="rounded-lg bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800">Muat ulang</button>
        </div>
    </div>
</div>
@endsection

@push('skrip')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
(() => {
    const root = document.getElementById('peta-halaman');
    if (!root || typeof L === 'undefined') return;

    const endpoint = root.dataset.endpoint;
    const searchInput = document.getElementById('cari-lokasi');
    const categoryButtons = [...document.querySelectorAll('.filter-chip')];
    const listElement = document.getElementById('daftar-lokasi');
    const countElement = document.getElementById('jumlah-lokasi');
    const errorElement = document.getElementById('status-gagal');
    let selectedCategory = root.dataset.selectedCategory || '';
    let searchTerm = '';
    let debounceTimer;
    let markers = new Map();
    let requestController;

    const map = L.map('peta-lokasi').setView([-6.9751, 107.6303], 16);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>'
    }).addTo(map);
    const markerLayer = L.featureGroup().addTo(map);

    function safeColor(value) {
        return typeof value === 'string' && /^#[0-9a-fA-F]{6}$/.test(value) ? value : '#64748b';
    }

    function markerColor(location) {
        if (location.kategori.length > 1) return '#7c3aed';
        return location.kategori.length === 1 ? safeColor(location.kategori[0].warna) : '#64748b';
    }

    function addText(parent, tag, value, className) {
        const element = document.createElement(tag);
        element.textContent = value ?? '';
        if (className) element.className = className;
        parent.appendChild(element);
        return element;
    }

    function safeDetailUrl(value) {
        if (typeof value !== 'string' || !value) return null;
        try {
            const parsed = new URL(value, window.location.origin);
            return parsed.origin === window.location.origin ? parsed.pathname + parsed.search : null;
        } catch {
            return null;
        }
    }

    function addDetailLink(parent, url, className) {
        const safe = safeDetailUrl(url);
        if (!safe) return null;
        const link = document.createElement('a');
        link.href = safe;
        link.textContent = 'Lihat detail';
        if (className) link.className = className;
        parent.appendChild(link);
        return link;
    }

    function popupContent(location) {
        const wrapper = document.createElement('div');
        wrapper.className = 'min-w-[170px]';
        addText(wrapper, 'strong', location.nama, 'block text-sm font-semibold text-slate-900');
        addText(wrapper, 'p', location.kode, 'mt-1 text-xs text-slate-500');
        if (location.area) addText(wrapper, 'p', location.area, 'mt-1 text-xs text-slate-600');
        if (location.kategori.length) {
            addText(wrapper, 'p', 'Kategori: ' + location.kategori.map(item => item.nama).join(', '), 'mt-2 text-xs text-slate-600');
        }
        addDetailLink(wrapper, location.detail_url, 'mt-2.5 inline-block text-xs font-semibold text-emerald-700 hover:text-emerald-900 hover:underline');
        return wrapper;
    }

    function updateChips() {
        categoryButtons.forEach(button => {
            const active = button.dataset.category === selectedCategory;
            button.classList.toggle('border-emerald-700', active);
            button.classList.toggle('bg-emerald-700', active);
            button.classList.toggle('text-white', active);
            button.classList.toggle('border-slate-200', !active);
            button.classList.toggle('bg-white', !active);
            button.classList.toggle('text-slate-600', !active);
        });
    }

    function renderLocations(locations) {
        markerLayer.clearLayers();
        markers = new Map();
        listElement.replaceChildren();
        countElement.textContent = String(locations.length);

        if (locations.length === 0) {
            addText(listElement, 'p', 'Lokasi belum tersedia untuk pilihan ini.', 'p-5 text-center text-sm text-slate-500');
            return;
        }

        locations.forEach(location => {
            const color = markerColor(location);
            const marker = L.circleMarker([location.lat, location.lng], {
                radius: 9, color, weight: 2, fillColor: color, fillOpacity: 0.88
            }).bindPopup(popupContent(location));
            marker.addTo(markerLayer);
            markers.set(String(location.id), marker);

            const card = document.createElement('div');
            card.className = 'w-full rounded-xl border border-slate-200 p-3 transition hover:border-emerald-300 hover:bg-emerald-50';
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'w-full text-left focus:outline-none focus:ring-2 focus:ring-emerald-200 rounded-lg';
            button.addEventListener('click', () => {
                map.setView([location.lat, location.lng], 18);
                marker.openPopup();
            });
            const top = document.createElement('div');
            top.className = 'flex items-start gap-3';
            const dot = document.createElement('span');
            dot.className = 'mt-1 h-3 w-3 shrink-0 rounded-full';
            dot.style.backgroundColor = color;
            top.appendChild(dot);
            const textWrap = document.createElement('div');
            textWrap.className = 'min-w-0 flex-1';
            addText(textWrap, 'span', location.nama, 'block text-sm font-semibold text-slate-800');
            addText(textWrap, 'span', location.kode, 'mt-0.5 block text-xs text-slate-500');
            if (location.area) addText(textWrap, 'span', location.area, 'mt-1 block text-xs text-slate-600');
            if (location.kategori.length) addText(textWrap, 'span', location.kategori.map(item => item.nama).join(' · '), 'mt-2 block text-xs font-medium text-emerald-800');
            top.appendChild(textWrap);
            button.appendChild(top);
            card.appendChild(button);
            addDetailLink(card, location.detail_url, 'mt-2.5 ml-6 inline-block text-xs font-semibold text-emerald-700 hover:text-emerald-900 hover:underline');
            listElement.appendChild(card);
        });

        if (locations.length === 1) {
            map.setView([locations[0].lat, locations[0].lng], 17);
        } else {
            const bounds = markerLayer.getBounds();
            if (bounds.isValid()) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 17 });
        }
    }

    async function loadLocations() {
        if (requestController) requestController.abort();
        requestController = new AbortController();
        errorElement.classList.add('hidden');
        listElement.replaceChildren();
        addText(listElement, 'p', 'Memuat lokasi...', 'p-4 text-center text-sm text-slate-500');
        const params = new URLSearchParams();
        if (selectedCategory) params.set('kategori', selectedCategory);
        if (searchTerm) params.set('q', searchTerm);
        try {
            const response = await fetch(endpoint + (params.size ? '?' + params.toString() : ''), {
                headers: { 'Accept': 'application/json' },
                signal: requestController.signal
            });
            if (!response.ok) throw new Error('Gagal memuat data lokasi');
            const payload = await response.json();
            renderLocations(Array.isArray(payload.data) ? payload.data : []);
        } catch (error) {
            if (error.name === 'AbortError') return;
            markerLayer.clearLayers();
            markers.clear();
            countElement.textContent = '0';
            listElement.replaceChildren();
            errorElement.classList.remove('hidden');
        }
    }

    categoryButtons.forEach(button => button.addEventListener('click', () => {
        selectedCategory = button.dataset.category;
        updateChips();
        loadLocations();
    }));
    searchInput.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => {
            searchTerm = searchInput.value.trim();
            loadLocations();
        }, 300);
    });
    document.getElementById('muat-ulang').addEventListener('click', loadLocations);

    updateChips();
    loadLocations();
    window.setTimeout(() => map.invalidateSize(), 150);
})();
</script>
@endpush
