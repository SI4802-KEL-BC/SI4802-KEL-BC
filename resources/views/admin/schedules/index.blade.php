@extends('layouts.app')

@section('judul', 'Jadwal Pengangkutan | PilahKu')
@section('halaman', 'Kelola Jadwal')

@section('breadcrumb')
    <span>Admin</span><span class="mx-2 text-[#B7C4BC]">/</span><span class="font-semibold text-[#0F2A1C]">Kelola Jadwal</span>
@endsection

@push('gaya')
<style>
.pk-jadwal button,.pk-jadwal input,.pk-jadwal select,.pk-jadwal textarea{font:inherit}
.pk-jadwal button{cursor:pointer}
.pk-jadwal .topline{font-size:12px;color:#738078;margin-bottom:12px}
.pk-jadwal .heading{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:28px}
.pk-jadwal h1{font-size:clamp(23px,3vw,30px);letter-spacing:-.04em;margin:0 0 7px}
.pk-jadwal .subtitle{color:#758079;font-size:13px;margin:0}
.pk-jadwal .primary,.pk-jadwal .secondary,.pk-jadwal .quiet{border:0;border-radius:9px;padding:11px 15px;font-weight:650;font-size:13px}
.pk-jadwal .primary{background:#20764b;color:white;box-shadow:0 4px 10px #20764b20}
.pk-jadwal .primary:hover{background:#17643e}
.pk-jadwal .secondary{background:#edf3ef;color:#335743}
.pk-jadwal .quiet{background:transparent;color:#607068;padding:8px 10px}
.pk-jadwal .toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px}
.pk-jadwal .tabs{display:flex;gap:5px;border-bottom:1px solid #dfe6e1}
.pk-jadwal .tab{padding:11px 14px;text-decoration:none;color:#718078;font-size:13px;font-weight:600;border-bottom:2px solid transparent;margin-bottom:-1px}
.pk-jadwal .tab.active{color:#20764b;border-color:#20764b}
.pk-jadwal .count{display:inline-grid;place-items:center;min-width:21px;height:21px;padding:0 6px;border-radius:20px;background:#edf2ee;font-size:11px;margin-left:4px}
.pk-jadwal .search{display:flex;gap:7px}
.pk-jadwal .search input{width:min(245px,45vw);border:1px solid #dce4de;border-radius:9px;padding:9px 11px;background:white}
.pk-jadwal .notice{border-radius:10px;padding:12px 15px;margin-bottom:18px;font-size:13px}
.pk-jadwal .notice.success{background:#e8f6ec;color:#23613b}
.pk-jadwal .notice.error{background:#fff0ed;color:#9f3b2d}
.pk-jadwal .layout{display:grid;grid-template-columns:minmax(0,1fr) 350px;gap:18px;align-items:start}
.pk-jadwal .card{background:white;border:1px solid #e4e9e5;border-radius:14px;box-shadow:0 3px 14px #253c2c08}
.pk-jadwal .table-wrap{overflow:auto}
.pk-jadwal table{width:100%;border-collapse:collapse;min-width:670px}
.pk-jadwal th{text-align:left;color:#839087;font-size:10px;text-transform:uppercase;letter-spacing:.08em;font-weight:700;padding:15px 17px;border-bottom:1px solid #edf0ed}
.pk-jadwal td{padding:15px 17px;border-bottom:1px solid #f0f2f0;font-size:12px;vertical-align:middle}
.pk-jadwal tbody tr:last-child td{border-bottom:0}
.pk-jadwal .category{display:flex;align-items:center;gap:9px;font-weight:650}
.pk-jadwal .dot{width:9px;height:9px;border-radius:50%;background:#738078}
.pk-jadwal .dot.organik{background:#2f855a}
.pk-jadwal .dot.plastik{background:#3182ce}
.pk-jadwal .dot.kertas{background:#d69e2e}
.pk-jadwal .muted{color:#79847d}
.pk-jadwal .pill{display:inline-flex;align-items:center;border-radius:30px;padding:5px 9px;background:#e9f6ec;color:#36744b;font-size:10px;font-weight:700}
.pk-jadwal .pill.off{background:#f0f1f0;color:#6b756e}
.pk-jadwal .actions{display:flex;gap:4px;white-space:nowrap}
.pk-jadwal .actions form{display:inline}
.pk-jadwal .text-action{border:0;background:none;color:#347354;font-size:11px;font-weight:650;padding:5px}
.pk-jadwal .text-action.danger{color:#a4493b}
.pk-jadwal .empty{padding:48px 20px;text-align:center;color:#839087;font-size:13px}
.pk-jadwal .pagination{padding:12px 17px;border-top:1px solid #edf0ed;font-size:12px}
.pk-jadwal .panel{padding:20px;position:sticky;top:18px}
.pk-jadwal .panel-head{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:17px}
.pk-jadwal h2{font-size:16px;margin:0 0 4px;letter-spacing:-.02em}
.pk-jadwal .panel-copy{font-size:11px;color:#839087;margin:0}
.pk-jadwal .field{margin-bottom:13px}
.pk-jadwal .field label,.pk-jadwal .field-label{display:block;font-size:11px;font-weight:700;color:#45534a;margin-bottom:6px}
.pk-jadwal .field input:not([type=checkbox]),.pk-jadwal .field select,.pk-jadwal .field textarea{width:100%;border:1px solid #dce4de;border-radius:8px;padding:9px 10px;background:white;color:#26342b;font-size:12px}
.pk-jadwal .field select[multiple]{height:84px}
.pk-jadwal .field textarea{resize:vertical;min-height:58px}
.pk-jadwal .field-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px}
.pk-jadwal .radio-row{display:flex;gap:5px}
.pk-jadwal .radio-option{flex:1}
.pk-jadwal .radio-option input{position:absolute;opacity:0}
.pk-jadwal .radio-option span{display:block;text-align:center;border:1px solid #dce4de;border-radius:8px;padding:9px 4px;font-size:10px;color:#657269}
.pk-jadwal .radio-option input:checked+span{border-color:#278051;background:#eef8f1;color:#20764b;font-weight:700}
.pk-jadwal .checkbox{display:flex;align-items:center;gap:8px;font-size:11px;color:#526158;margin:3px 0 13px}
.pk-jadwal .checkbox input{accent-color:#20764b}
.pk-jadwal .hint{font-size:10px;color:#849087;margin:5px 0 0}
.pk-jadwal .error-text{font-size:10px;color:#b34837;margin-top:5px}
.pk-jadwal .form-actions{display:flex;justify-content:flex-end;gap:8px;padding-top:6px}
.pk-jadwal .form-actions .primary{min-width:138px}
.pk-jadwal .hidden{display:none!important}
.pk-jadwal .mobile-title{display:none}
@media(max-width:1100px){.pk-jadwal .layout{grid-template-columns:minmax(0,1fr)}.pk-jadwal .panel{position:static}.pk-jadwal .panel[hidden]{display:none!important}}
@media(max-width:700px){.pk-jadwal .heading{display:block}.pk-jadwal .heading .primary{margin-top:16px;width:100%}.pk-jadwal .toolbar{align-items:flex-start;flex-direction:column}.pk-jadwal .search,.pk-jadwal .search input{width:100%}.pk-jadwal .panel{padding:16px}.pk-jadwal .field-grid{gap:7px}}
.pk-jadwal .layout:has(> .panel[hidden]){grid-template-columns:minmax(0,1fr)}
.pk-jadwal h1{font-weight:700;color:#0B2E1D}.pk-jadwal h2{font-weight:650}
</style>
@endpush

@section('isi')
<div class="pk-jadwal">
        <header class="heading">
            <div>
                <h1>Jadwal Pengangkutan</h1>
                <p class="subtitle">Atur jadwal pengangkutan sampah kampus. Jadwal yang tidak berlaku dinonaktifkan, bukan dihapus.</p>
            </div>
            <button type="button" class="primary" id="add-schedule">＋ Tambah Jadwal</button>
        </header>
        {{-- Notifikasi berhasil ditampilkan layout utama (hilang sendiri setelah 5 detik). --}}
        @if ($errors->has('status'))
            <div class="notice error" role="alert">{{ $errors->first('status') }}</div>
        @endif

        <div class="toolbar">
            <div class="tabs">
                <a class="tab {{ $status === 'aktif' ? 'active' : '' }}" href="{{ route('admin.schedules.index', ['status' => 'aktif']) }}">Aktif <span class="count">{{ $activeCount }}</span></a>
                <a class="tab {{ $status === 'nonaktif' ? 'active' : '' }}" href="{{ route('admin.schedules.index', ['status' => 'nonaktif']) }}">Nonaktif <span class="count">{{ $inactiveCount }}</span></a>
            </div>
            <form class="search" method="GET" action="{{ route('admin.schedules.index') }}">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari kategori atau area..." aria-label="Cari kategori atau area">
                <button class="secondary" type="submit">Cari</button>
            </form>
        </div>

        @if ($errors->has('jam_angkut') && !old('_method'))
            <div class="notice error" role="alert">{{ $errors->first('jam_angkut') }}</div>
        @endif

        <div class="layout">
            <section class="card">
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr><th>Kategori</th><th>Area</th><th>Pola</th><th>Jam angkut</th><th>Status</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                        @forelse ($schedules as $schedule)
                            @php
                                $scheduleData = $schedule->only(['id_jadwal', 'id_kategori', 'pola', 'interval_hari', 'hari_ke', 'hari', 'berlaku_mulai', 'berlaku_sampai', 'jam_buang_mulai', 'jam_buang_selesai', 'jam_angkut', 'catatan', 'kirim_pengingat', 'semua_area']);
                                $scheduleData['berlaku_mulai'] = $schedule->berlaku_mulai?->format('Y-m-d');
                                $scheduleData['berlaku_sampai'] = $schedule->berlaku_sampai?->format('Y-m-d');
                                $scheduleData['id_lokasi'] = $schedule->locations->pluck('id_lokasi')->all();
                            @endphp
                            <tr>
                                <td><span class="category"><span class="dot {{ strtolower($schedule->category->nama) }}"></span>{{ $schedule->category->nama }}</span></td>
                                <td>{{ $schedule->semua_area ? 'Semua area' : $schedule->locations->pluck('nama')->join(', ') }}</td>
                                <td>{{ ucfirst($schedule->pola) }}{{ $schedule->pola === 'siklus' ? ' '.$schedule->interval_hari.' hari' : '' }}</td>
                                <td>{{ substr($schedule->jam_angkut, 0, 5) }}</td>
                                <td><span class="pill {{ $schedule->status === 'nonaktif' ? 'off' : '' }}">{{ ucfirst($schedule->status) }}</span></td>
                                <td>
                                    <div class="actions">
                                        <button type="button" class="text-action edit-schedule" data-schedule='@json($scheduleData, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)'>Edit</button>
                                        <form method="POST" action="{{ route('admin.schedules.status', $schedule) }}" onsubmit="return confirm('Yakin ingin {{ $schedule->status === 'aktif' ? 'menonaktifkan' : 'mengaktifkan' }} jadwal ini?')">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $schedule->status === 'aktif' ? 'nonaktif' : 'aktif' }}">
                                            <button class="text-action {{ $schedule->status === 'aktif' ? 'danger' : '' }}" type="submit">{{ $schedule->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="empty">Belum ada jadwal {{ $status }}.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($schedules->hasPages())
                    <div class="pagination">{{ $schedules->links() }}</div>
                @endif
            </section>

            <aside class="card panel" id="schedule-panel" @if (!$errors->any()) hidden @endif>
                <div class="panel-head">
                    <div><h2 id="form-title">Tambah Jadwal</h2><p class="panel-copy">Lengkapi informasi jadwal pengangkutan.</p></div>
                    <button class="quiet" type="button" id="close-panel" aria-label="Tutup form">✕</button>
                </div>
                <form id="schedule-form" method="POST" action="{{ route('admin.schedules.store') }}">
                    @csrf
                    <input type="hidden" name="_method" id="form-method" value="POST">
                    <input type="hidden" name="edit_id" id="edit-id" value="">
                    <div class="field">
                        <label for="id_kategori">Kategori</label>
                        <select id="id_kategori" name="id_kategori" required>
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id_kategori }}">{{ $category->nama }}</option>
                            @endforeach
                        </select>
                        @error('id_kategori')<div class="error-text">{{ $message }}</div>@enderror
                    </div>
                    <label class="checkbox"><input type="checkbox" name="semua_area" value="1" id="semua-area"> Semua area</label>
                    <div class="field" id="location-field">
                        <label for="id_lokasi">Area / titik (pilih satu atau lebih)</label>
                        <select id="id_lokasi" name="id_lokasi[]" multiple size="3">
                            @foreach ($locations as $location)
                                <option value="{{ $location->id_lokasi }}">{{ $location->nama }}</option>
                            @endforeach
                        </select>
                        @error('id_lokasi')<div class="error-text">{{ $message }}</div>@enderror
                        @error('id_lokasi.*')<div class="error-text">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <span class="field-label">Pola pengulangan</span>
                        <div class="radio-row">
                            @foreach (['siklus' => 'Siklus', 'mingguan' => 'Mingguan', 'sekali' => 'Sekali'] as $value => $label)
                                <label class="radio-option"><input type="radio" name="pola" value="{{ $value }}" {{ $value === 'mingguan' ? 'checked' : '' }}><span>{{ $label }}</span></label>
                            @endforeach
                        </div>
                    </div>
                    <div class="field-grid" id="cycle-fields">
                        <div class="field"><label for="interval_hari">Siklus (hari)</label><input id="interval_hari" name="interval_hari" type="number" min="1" max="365" placeholder="Contoh: 3"></div>
                        <div class="field"><label for="hari_ke">Hari ke-</label><input id="hari_ke" name="hari_ke" type="number" min="1" placeholder="Contoh: 1"></div>
                    </div>
                    <div class="field hidden" id="weekday-field">
                        <label for="hari">Hari</label>
                        <select id="hari" name="hari">
                            <option value="">Pilih hari</option>
                            @foreach (['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu'] as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field-grid">
                        <div class="field"><label for="berlaku_mulai">Mulai berlaku</label><input id="berlaku_mulai" name="berlaku_mulai" type="date" required></div>
                        <div class="field"><label for="berlaku_sampai">Berlaku sampai</label><input id="berlaku_sampai" name="berlaku_sampai" type="date"></div>
                    </div>
                    <div class="field-grid">
                        <div class="field"><label for="jam_buang_mulai">Buang mulai</label><input id="jam_buang_mulai" name="jam_buang_mulai" type="time" required>@error('jam_buang_mulai')<div class="error-text">{{ $message }}</div>@enderror</div>
                        <div class="field"><label for="jam_buang_selesai">Buang selesai</label><input id="jam_buang_selesai" name="jam_buang_selesai" type="time" required>@error('jam_buang_selesai')<div class="error-text">{{ $message }}</div>@enderror</div>
                    </div>
                    <div class="field"><label for="jam_angkut">Jam angkut</label><input id="jam_angkut" name="jam_angkut" type="time" required>@error('jam_angkut')<div class="error-text">{{ $message }}</div>@enderror</div>
                    <div class="field"><label for="catatan">Catatan <span class="muted">(opsional)</span></label><textarea id="catatan" name="catatan" maxlength="255" placeholder="Maksimal 255 karakter"></textarea></div>
                    <label class="checkbox"><input type="checkbox" name="kirim_pengingat" value="1" id="kirim-pengingat" checked> Kirim pengingat ke pengguna</label>
                    @foreach (['hari', 'interval_hari', 'hari_ke', 'berlaku_mulai', 'berlaku_sampai', 'catatan'] as $field)
                        @error($field)<div class="error-text">{{ $message }}</div>@enderror
                    @endforeach
                    <div class="form-actions"><button type="button" class="secondary" id="cancel-form">Batal</button><button type="submit" class="primary">Simpan Jadwal</button></div>
                </form>
            </aside>
        </div>
    </div>
@endsection

@push('skrip')
<script>
(() => {
    const panel = document.getElementById('schedule-panel');
    const form = document.getElementById('schedule-form');
    const method = document.getElementById('form-method');
    const title = document.getElementById('form-title');
    const patternInputs = [...document.querySelectorAll('input[name="pola"]')];
    const cycleFields = document.getElementById('cycle-fields');
    const weekdayField = document.getElementById('weekday-field');
    const updatePattern = (pattern) => {
        cycleFields.classList.toggle('hidden', pattern !== 'siklus');
        weekdayField.classList.toggle('hidden', pattern !== 'mingguan');
        document.getElementById('interval_hari').required = pattern === 'siklus';
        document.getElementById('hari_ke').required = pattern === 'siklus';
        document.getElementById('hari').required = pattern === 'mingguan';
    };
    const openForm = (schedule = null) => {
        form.reset();
        form.action = schedule
            ? `{{ url('/admin/jadwal-pengangkutan') }}/${schedule.id_jadwal}`
            : `{{ route('admin.schedules.store') }}`;
        method.value = schedule ? 'PUT' : 'POST';
        document.getElementById('edit-id').value = schedule ? schedule.id_jadwal : '';
        title.textContent = schedule ? 'Edit Jadwal' : 'Tambah Jadwal';
        document.getElementById('kirim-pengingat').checked = schedule ? Boolean(schedule.kirim_pengingat) : true;
        if (schedule) {
            for (const field of ['id_kategori', 'interval_hari', 'hari_ke', 'hari', 'berlaku_mulai', 'berlaku_sampai', 'jam_buang_mulai', 'jam_buang_selesai', 'jam_angkut', 'catatan']) {
                if (schedule[field] !== null && schedule[field] !== undefined) {
                    const input = document.getElementById(field);
                    // Kolom TIME dari database berformat JJ:MM:DD, sedangkan validasi meminta JJ:MM.
                    if (input) input.value = field.startsWith('jam_') ? String(schedule[field]).slice(0, 5) : schedule[field];
                }
            }
            const pattern = document.querySelector(`input[name="pola"][value="${schedule.pola}"]`);
            if (pattern) pattern.checked = true;
            document.getElementById('semua-area').checked = Boolean(schedule.semua_area);
            for (const option of document.getElementById('id_lokasi').options) {
                option.selected = schedule.id_lokasi.includes(Number(option.value));
            }
        } else {
            document.querySelector('input[name="pola"][value="mingguan"]').checked = true;
        }
        updatePattern(form.querySelector('input[name="pola"]:checked').value);
        document.getElementById('location-field').classList.toggle('hidden', document.getElementById('semua-area').checked);
        panel.hidden = false;
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };
    const closeForm = () => { panel.hidden = true; };
    document.getElementById('add-schedule').addEventListener('click', () => openForm());
    document.getElementById('close-panel').addEventListener('click', closeForm);
    document.getElementById('cancel-form').addEventListener('click', closeForm);
    document.querySelectorAll('.edit-schedule').forEach((button) => {
        button.addEventListener('click', () => openForm(JSON.parse(button.dataset.schedule)));
    });
    patternInputs.forEach((input) => input.addEventListener('change', () => {
        updatePattern(input.value);
        document.getElementById('berlaku_mulai').setCustomValidity('');
        document.getElementById('berlaku_sampai').setCustomValidity('');
    }));
    document.getElementById('semua-area').addEventListener('change', (event) => {
        document.getElementById('location-field').classList.toggle('hidden', event.target.checked);
        document.getElementById('id_lokasi').setCustomValidity('');
    });
    document.getElementById('id_lokasi').addEventListener('change', () => {
        document.getElementById('id_lokasi').setCustomValidity('');
    });
    form.addEventListener('submit', (event) => {
        const start = document.getElementById('jam_buang_mulai').value;
        const end = document.getElementById('jam_buang_selesai').value;
        const haul = document.getElementById('jam_angkut').value;
        const dateStartInput = document.getElementById('berlaku_mulai');
        const dateEndInput = document.getElementById('berlaku_sampai');
        const dateStart = dateStartInput.value;
        const dateEnd = dateEndInput.value;
        const locationSelect = document.getElementById('id_lokasi');
        if (!document.getElementById('semua-area').checked && ![...locationSelect.selectedOptions].length) {
            event.preventDefault();
            locationSelect.setCustomValidity('Pilih setidaknya satu lokasi atau pilih Semua area.');
            locationSelect.reportValidity();
            return;
        }
        locationSelect.setCustomValidity('');
        const selectedWeekday = document.getElementById('hari').value;
        const weekdayNumbers = { senin: 1, selasa: 2, rabu: 3, kamis: 4, jumat: 5, sabtu: 6, minggu: 0 };
        if (form.querySelector('input[name="pola"]:checked').value === 'mingguan' && selectedWeekday) {
            const expectedWeekday = weekdayNumbers[selectedWeekday];
            if (dateStart && new Date(`${dateStart}T00:00:00`).getDay() !== expectedWeekday) {
                event.preventDefault();
                dateStartInput.setCustomValidity(`Tanggal harus ${document.getElementById('hari').selectedOptions[0].text}.`);
                dateStartInput.reportValidity();
                return;
            }
            if (dateEnd && new Date(`${dateEnd}T00:00:00`).getDay() !== expectedWeekday) {
                event.preventDefault();
                dateEndInput.setCustomValidity(`Tanggal harus ${document.getElementById('hari').selectedOptions[0].text}.`);
                dateEndInput.reportValidity();
                return;
            }
        }
        if (end <= start || haul < end || (dateEnd && dateEnd < dateStart)) {
            event.preventDefault();
            alert('Periksa kembali rentang jam buang, jam angkut, dan periode berlaku.');
        }
    });
    for (const input of [document.getElementById('berlaku_mulai'), document.getElementById('berlaku_sampai'), document.getElementById('hari')]) {
        input.addEventListener('change', () => {
            document.getElementById('berlaku_mulai').setCustomValidity('');
            document.getElementById('berlaku_sampai').setCustomValidity('');
        });
    }
    updatePattern('mingguan');
    @if ($errors->any())
        const editButton = [...document.querySelectorAll('.edit-schedule')].find((button) => {
            return JSON.parse(button.dataset.schedule).id_jadwal === Number(@json(session('edit_schedule') ?? old('edit_id')));
        });
        openForm(editButton ? JSON.parse(editButton.dataset.schedule) : null);
        const oldInput = @json(old());
        for (const [name, value] of Object.entries(oldInput)) {
            if (name === '_token' || name === '_method' || name === 'id_lokasi') continue;
            const input = form.elements.namedItem(name);
            if (input && input.type !== 'radio' && input.type !== 'checkbox') input.value = value;
        }
        if (oldInput.id_lokasi) {
            for (const option of document.getElementById('id_lokasi').options) {
                option.selected = oldInput.id_lokasi.map(Number).includes(Number(option.value));
            }
        }
        if (oldInput.semua_area) document.getElementById('semua-area').checked = true;
        if (oldInput.kirim_pengingat === undefined) document.getElementById('kirim-pengingat').checked = false;
        if (oldInput.pola) {
            document.querySelector(`input[name="pola"][value="${oldInput.pola}"]`).checked = true;
            updatePattern(oldInput.pola);
        }
        document.getElementById('location-field').classList.toggle('hidden', document.getElementById('semua-area').checked);
    @endif
})();
</script>
@endpush
