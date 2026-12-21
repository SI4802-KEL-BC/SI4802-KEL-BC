@extends('layouts.app')

@section('judul', 'Jadwal Pengangkutan | PilahKu')
@section('halaman', 'Jadwal Pengangkutan')

@section('breadcrumb')
    <span>Informasi</span><span class="mx-2 text-[#B7C4BC]">/</span><span class="font-semibold text-[#0F2A1C]">Jadwal Pengangkutan</span>
@endsection

@push('gaya')
<style>
.pk-jadwal a{color:inherit}
.pk-jadwal button,.pk-jadwal input,.pk-jadwal select{font:inherit}
.pk-jadwal .topline{font-size:12px;color:#738078;margin-bottom:12px}
.pk-jadwal .heading{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:23px}
.pk-jadwal h1{font-size:clamp(23px,3vw,30px);letter-spacing:-.04em;margin:0 0 7px}
.pk-jadwal .subtitle{color:#758079;font-size:13px;margin:0}
.pk-jadwal .primary,.pk-jadwal .secondary{display:inline-flex;align-items:center;justify-content:center;text-decoration:none;border:0;border-radius:9px;padding:11px 15px;font-weight:650;font-size:13px}
.pk-jadwal .primary{background:#20764b;color:white;box-shadow:0 4px 10px #20764b20}
.pk-jadwal .primary:hover{background:#17643e}
.pk-jadwal .secondary{background:#edf3ef;color:#335743}
.pk-jadwal .card{background:white;border:1px solid #e4e9e5;border-radius:14px;box-shadow:0 3px 14px #253c2c08}
.pk-jadwal .hero{position:relative;overflow:hidden;background:linear-gradient(115deg,#1d7149,#2f9461);color:white;padding:25px 27px;display:grid;grid-template-columns:minmax(0,1fr) 210px;gap:18px;margin-bottom:21px}
.pk-jadwal .hero:after{content:"";position:absolute;width:270px;height:270px;border:1px solid #ffffff20;border-radius:50%;right:105px;top:-180px;box-shadow:0 0 0 30px #ffffff08,0 0 0 60px #ffffff06;pointer-events:none}
.pk-jadwal .hero-label{font-size:11px;text-transform:uppercase;letter-spacing:.12em;color:#d0edda;font-weight:700}
.pk-jadwal .hero h2{font-size:22px;letter-spacing:-.03em;margin:8px 0}
.pk-jadwal .hero-copy{font-size:13px;color:#e3f2e8;margin:0;line-height:1.55}
.pk-jadwal .countdown{position:relative;z-index:1;align-self:center;border:1px solid #ffffff40;background:#ffffff16;border-radius:13px;padding:15px 17px}
.pk-jadwal .countdown-label{font-size:10px;color:#e0f0e5}
.pk-jadwal .countdown-value{font-size:25px;font-weight:750;letter-spacing:-.03em;margin-top:5px;font-variant-numeric:tabular-nums}
.pk-jadwal .countdown-done{font-size:14px;font-weight:700;margin-top:8px}
.pk-jadwal .section-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:23px 0 11px}
.pk-jadwal h2{font-size:16px;margin:0;letter-spacing:-.02em}
.pk-jadwal .section-note{font-size:11px;color:#849087}
.pk-jadwal .week-nav{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:9px}
.pk-jadwal .day-card{display:flex;flex-direction:column;align-items:center;gap:7px;min-height:94px;padding:12px 6px;border:1px solid #e4e9e5;border-radius:12px;text-decoration:none;background:#fff;color:#5d6a61;transition:.15s}
.pk-jadwal .day-card:hover{border-color:#90bda0;transform:translateY(-1px)}
.pk-jadwal .day-name{font-size:11px;font-weight:700}
.pk-jadwal .day-date{font-size:19px;font-weight:750;color:#26382d;line-height:1}
.pk-jadwal .day-haul-time{font-size:9px;color:#65736a;text-align:center;line-height:1.35}
.pk-jadwal .day-card.selected{background:#e8f5ec;border-color:#76ae88;color:#246541}
.pk-jadwal .day-card.selected .day-date{color:#17643e}
.pk-jadwal .day-card.today:not(.selected){box-shadow:inset 0 0 0 1px #b4cbb9}
.pk-jadwal .today-mark{font-size:8px;color:#2d7950;font-weight:700;min-height:10px}
.pk-jadwal .filters{display:flex;align-items:end;gap:10px;flex-wrap:wrap;padding:14px 14px 34px;margin:15px 0}
.pk-jadwal .filter-field{position:relative;display:flex;flex-direction:column;gap:6px;min-width:180px}
.pk-jadwal .filter-field label{font-size:10px;color:#647168;font-weight:700}
/* Catatan di bawah kolom tanggal tidak ikut menambah tinggi kolom, supaya tanggal, area, dan tombol sejajar. */
.pk-jadwal .filter-note{position:absolute;top:100%;left:0;margin-top:5px;white-space:nowrap;font-size:9px;color:#839087}
.pk-jadwal .filter-field input,.pk-jadwal .filter-field select{border:1px solid #dce4de;border-radius:8px;padding:9px 10px;background:white;color:#26342b;font-size:12px;min-height:38px}
.pk-jadwal .filter-actions{display:flex;gap:8px}
.pk-jadwal .clear-link{font-size:12px;text-decoration:none;color:#607068;padding:10px}
.pk-jadwal .content-grid{display:grid;grid-template-columns:minmax(0,1fr) 255px;gap:16px;align-items:start}
.pk-jadwal .table-card{overflow:hidden}
.pk-jadwal .table-title{padding:17px 18px 13px}
.pk-jadwal .table-title h2{font-size:15px}
.pk-jadwal .table-title p{margin:5px 0 0;font-size:11px;color:#839087}
.pk-jadwal .table-wrap{overflow:auto}
.pk-jadwal table{width:100%;border-collapse:collapse;min-width:680px}
.pk-jadwal th{text-align:left;color:#839087;font-size:10px;text-transform:uppercase;letter-spacing:.08em;font-weight:700;padding:12px 14px;border-bottom:1px solid #edf0ed}
.pk-jadwal td{padding:13px 14px;border-bottom:1px solid #f0f2f0;font-size:12px;vertical-align:middle}
.pk-jadwal tbody tr:last-child td{border-bottom:0}
.pk-jadwal .category-badge{display:inline-flex;align-items:center;gap:7px;padding:6px 9px;border-radius:30px;font-size:11px;font-weight:700;white-space:nowrap}
.pk-jadwal .category-dot{width:8px;height:8px;border-radius:50%;background:#738078}
.pk-jadwal .category-organik{background:#e8f5ec;color:#286b42}
.pk-jadwal .category-organik .category-dot{background:#2f855a}
.pk-jadwal .category-plastik{background:#eaf2fb;color:#2b5f9a}
.pk-jadwal .category-plastik .category-dot{background:#3182ce}
.pk-jadwal .category-kertas{background:#fff7df;color:#8b6817}
.pk-jadwal .category-kertas .category-dot{background:#d69e2e}
.pk-jadwal .status{display:inline-flex;padding:6px 9px;border-radius:30px;font-size:10px;font-weight:700;white-space:nowrap}
.pk-jadwal .status.scheduled{background:#fff4d8;color:#8c6817}
.pk-jadwal .status.done{background:#e8f5ec;color:#286b42}
.pk-jadwal .empty{padding:39px 20px;text-align:center;color:#718078;font-size:13px}
.pk-jadwal .empty strong{display:block;color:#33443a;font-size:14px;margin-bottom:6px}
.pk-jadwal .error{background:#fff0ed;border:1px solid #f4d0c9;color:#9f3b2d;padding:11px 14px;border-radius:9px;font-size:12px;margin:0 0 13px}
.pk-jadwal .reminder{padding:19px}
.pk-jadwal .reminder-icon{width:36px;height:36px;display:grid;place-items:center;border-radius:11px;background:#e8f5ec;color:#20764b;font-size:17px;margin-bottom:14px}
.pk-jadwal .reminder h2{font-size:15px}
.pk-jadwal .reminder p{font-size:11px;color:#77837b;line-height:1.6;margin:8px 0 15px}
.pk-jadwal .reminder .primary{width:100%;font-size:11px;padding:10px}
.pk-jadwal .reminder-hint{margin-top:9px!important;font-size:10px!important}
.pk-jadwal .footer-note{font-size:10px;color:#89938c;margin-top:17px}
@media(max-width:1050px){.pk-jadwal .content-grid{grid-template-columns:minmax(0,1fr)}.pk-jadwal .reminder{display:grid;grid-template-columns:40px 1fr auto;align-items:center;gap:12px}.pk-jadwal .reminder-icon{margin:0}.pk-jadwal .reminder p{margin:4px 0}.pk-jadwal .reminder .primary{width:auto}.pk-jadwal .reminder-hint{display:none}}
@media(max-width:700px){.pk-jadwal .heading{align-items:flex-start}.pk-jadwal .heading .primary{font-size:11px;padding:10px}.pk-jadwal .hero{grid-template-columns:1fr;padding:20px;gap:15px}.pk-jadwal .hero h2{font-size:20px}.pk-jadwal .countdown{max-width:none}.pk-jadwal .countdown-value{font-size:23px}.pk-jadwal .week-nav{gap:5px}.pk-jadwal .day-card{min-height:82px;padding:10px 2px;gap:6px}.pk-jadwal .day-name{font-size:9px}.pk-jadwal .day-date{font-size:17px}.pk-jadwal .day-haul-time{font-size:7px}.pk-jadwal .today-mark{font-size:7px}.pk-jadwal .filters{display:grid;grid-template-columns:1fr 1fr;gap:9px;padding:12px}.pk-jadwal .filter-note{position:static;margin-top:0;white-space:normal}.pk-jadwal .filter-field{min-width:0}.pk-jadwal .filter-field select,.pk-jadwal .filter-field input{width:100%;font-size:11px}.pk-jadwal .filter-actions{grid-column:1/-1}.pk-jadwal .filter-actions .primary{flex:1}.pk-jadwal .clear-link{text-align:center}.pk-jadwal .table-card{background:transparent;border:0;box-shadow:none}.pk-jadwal .table-title{padding:13px 1px}.pk-jadwal .table-wrap{overflow:visible}.pk-jadwal table{min-width:0;display:block}.pk-jadwal thead{display:none}.pk-jadwal tbody{display:grid;gap:10px}.pk-jadwal tbody tr{display:grid;grid-template-columns:1fr 1fr;gap:0;background:#fff;border:1px solid #e4e9e5;border-radius:12px;box-shadow:0 3px 14px #253c2c08;overflow:hidden}.pk-jadwal tbody tr td{display:flex;flex-direction:column;gap:5px;padding:11px 12px;border-bottom:1px solid #f0f2f0;font-size:12px;min-width:0}.pk-jadwal tbody tr td:before{content:attr(data-label);font-size:9px;text-transform:uppercase;letter-spacing:.06em;color:#89938c;font-weight:700}.pk-jadwal tbody tr td:last-child{border-bottom:0}.pk-jadwal .empty-cell{grid-column:1/-1}.pk-jadwal .empty-cell:before{display:none}.pk-jadwal .empty{padding:27px 12px}.pk-jadwal .reminder{grid-template-columns:34px minmax(0,1fr);padding:15px}.pk-jadwal .reminder .primary{grid-column:1/-1;width:100%}.pk-jadwal .section-head{margin-top:20px}.pk-jadwal .section-note{font-size:9px}.pk-jadwal .footer-note{line-height:1.5}}
.pk-jadwal h1{font-weight:700;color:#0B2E1D}.pk-jadwal h2{font-weight:650}
</style>
@endpush

@section('isi')
<div class="pk-jadwal">
        <header class="heading">
            <div>
                <h1>Jadwal Pengangkutan</h1>
                <p class="subtitle">Lihat jadwal aktif pengangkutan sampah di lingkungan kampus.</p>
            </div>
            <a class="primary" href="{{ route('pengingat.index') }}">Atur Pengingat <span aria-hidden="true">&nbsp;↗</span></a>
        </header>

        @if ($filterError)
            <div class="error" role="alert">
                {{ $filterError }}
                <a href="{{ route('schedules.public') }}">Muat ulang jadwal</a>
            </div>
        @endif

        <section class="card hero" aria-labelledby="today-title">
            <div>
                <div class="hero-label">Hari Ini · {{ $weekdayLong[$today->dayOfWeek] }}, {{ $today->format('d') }} {{ $monthNames[$today->month] }} {{ $today->year }}</div>
                <h2 id="today-title">Jadwal Pengangkutan</h2>
                @if ($highlightSchedule)
                    @php
                    $todayLocations = $selectedLocation?->nama
                        ?? ($highlightSchedule->semua_area
                            ? 'semua area'
                            : ($highlightSchedule->locations->pluck('nama')->join(', ') ?: 'area terpilih'));
                    @endphp
                    <p class="hero-copy">
                        {{ $highlightSchedule->category->nama }} · Buang pukul {{ substr($highlightSchedule->jam_buang_mulai, 0, 5) }}–{{ substr($highlightSchedule->jam_buang_selesai, 0, 5) }}
                        · Pengangkutan mulai {{ substr($highlightSchedule->jam_angkut, 0, 5) }} di {{ $todayLocations }}.
                    </p>
                @else
                    <p class="hero-copy">Belum ada jadwal aktif untuk hari ini{{ $selectedLocation ? ' di '.$selectedLocation->nama : '' }}.</p>
                @endif
            </div>
            <div class="countdown">
                <div class="countdown-label">Pengangkutan dalam</div>
                @if ($countdownSeconds !== null)
                    <div class="countdown-value" id="countdown" data-seconds="{{ $countdownSeconds }}">--:--:--</div>
                @elseif ($todaySchedules->isNotEmpty())
                    <div class="countdown-done">Pengangkutan hari ini selesai</div>
                @else
                    <div class="countdown-done">Tidak ada jadwal hari ini</div>
                @endif
            </div>
        </section>

        <section aria-labelledby="week-title">
            <div class="section-head">
                <h2 id="week-title">Minggu Ini</h2>
                <span class="section-note">{{ $weekDays->first()['date']->format('d') }} {{ $monthNames[$weekDays->first()['date']->month] }} – {{ $weekDays->last()['date']->format('d') }} {{ $monthNames[$weekDays->last()['date']->month] }}</span>
            </div>
            <div class="week-nav">
                @foreach ($weekDays as $day)
                    <a class="day-card {{ $day['selected'] ? 'selected' : '' }} {{ $day['today'] ? 'today' : '' }}"
                       href="{{ route('schedules.public', array_filter(['tanggal' => $day['date']->toDateString(), 'lokasi' => $selectedLocationId])) }}"
                       aria-current="{{ $day['selected'] ? 'date' : 'false' }}">
                        <span class="day-name">{{ $day['label'] }}</span>
                        <span class="day-date">{{ $day['date']->format('d') }}</span>
                        <span class="day-haul-time">
                            {{ $day['haulTimes'] === [] ? 'Tidak ada jadwal' : 'Angkut '.implode(' · ', $day['haulTimes']) }}
                        </span>
                        <span class="today-mark">{{ $day['today'] ? 'Hari ini' : '' }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <form class="card filters" method="GET" action="{{ route('schedules.public') }}">
            <div class="filter-field">
                <label for="tanggal">Tanggal (opsional)</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $tanggalDipilih ? $selectedDate->toDateString() : '' }}">
                <span class="filter-note">Kosongkan untuk melihat semua riwayat jadwal di area ini.</span>
            </div>
            <div class="filter-field">
                <label for="lokasi">Area pengangkutan (wajib)</label>
                <select id="lokasi" name="lokasi" required>
                    <option value="" disabled @selected($selectedLocationId === null)>Pilih area</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id_lokasi }}" @selected($selectedLocationId === $location->id_lokasi)>{{ $location->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-actions">
                <button class="primary" type="submit">Terapkan Filter</button>
                <a class="clear-link" href="{{ route('schedules.public') }}">Reset</a>
            </div>
        </form>

        <div class="content-grid">
            <section class="card table-card" aria-labelledby="table-title">
                <div class="table-title">
                    <h2 id="table-title">
                        @if ($tampilkanSemuaRiwayat)
                            Semua Jadwal per Area
                        @else
                            Jadwal per Area — {{ $weekdayLong[$selectedDate->dayOfWeek] }}, {{ $selectedDate->format('d') }} {{ $monthNames[$selectedDate->month] }}
                        @endif
                    </h2>
                    @if ($tampilkanSemuaRiwayat)
                        <p>{{ $rows->count() }} jadwal pengangkutan di area ini</p>
                    @else
                        <p>{{ $rows->count() }} titik pengangkutan</p>
                    @endif
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Area</th><th>Titik</th><th>Kategori</th><th>Jam Buang</th><th>Jam Angkut</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($rows as $row)
                            @php
                                $schedule = $row['schedule'];
                                $categoryClass = match (strtolower($schedule->category->nama)) {
                                    'organik' => 'category-organik',
                                    'plastik' => 'category-plastik',
                                    'kertas' => 'category-kertas',
                                    default => '',
                                };
                            @endphp
                            <tr>
                                <td data-label="Tanggal">{{ $row['date']->format('d/m/Y') }}</td>
                                <td data-label="Area">{{ $row['area'] }}</td>
                                <td data-label="Titik">{{ $row['point'] }}</td>
                                <td data-label="Kategori"><span class="category-badge {{ $categoryClass }}"><span class="category-dot"></span>{{ $schedule->category->nama }}</span></td>
                                <td data-label="Jam Buang">{{ substr($schedule->jam_buang_mulai, 0, 5) }}–{{ substr($schedule->jam_buang_selesai, 0, 5) }}</td>
                                <td data-label="Jam Angkut">{{ substr($schedule->jam_angkut, 0, 5) }}</td>
                                <td data-label="Status"><span class="status {{ $row['status'] === 'Sudah diangkut' ? 'done' : 'scheduled' }}">{{ $row['status'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td class="empty-cell" colspan="7"><div class="empty"><strong>Jadwal belum tersedia</strong>
                                @if ($selectedLocationId === null)
                                    Pilih lokasi untuk melihat jadwal.
                                @elseif ($tampilkanSemuaRiwayat)
                                    Tidak ada riwayat jadwal di area ini.
                                @else
                                    Tidak ada jadwal untuk tanggal atau lokasi yang dipilih. Coba pilih tanggal lain.
                                @endif
                            </div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <aside class="card reminder" id="pengingat">
                <div class="reminder-icon" aria-hidden="true">♧</div>
                <div>
                    <h2>Pengingat Kamu</h2>
                    <p>Atur pengingat agar tidak melewatkan jadwal pengangkutan berikutnya.</p>
                </div>
                <a class="primary" href="{{ route('pengingat.index') }}">Atur Pengingat</a>
            </aside>
        </div>
        <p class="footer-note">Jadwal mengikuti data aktif yang dikelola oleh admin. Status pengangkutan dihitung berdasarkan waktu WIB.</p>
    </div>
@endsection

@push('skrip')
@if ($countdownSeconds !== null)
    <script>
        (() => {
            const countdown = document.getElementById('countdown');
            let remainingSeconds = Number(countdown.dataset.seconds);
            const renderCountdown = () => {
                if (remainingSeconds <= 0) {
                    countdown.textContent = '00:00:00';
                    return;
                }
                const hours = Math.floor(remainingSeconds / 3600);
                const minutes = Math.floor((remainingSeconds % 3600) / 60);
                const seconds = remainingSeconds % 60;
                countdown.textContent = [hours, minutes, seconds]
                    .map((part) => String(part).padStart(2, '0'))
                    .join(':');
                remainingSeconds -= 1;
            };
            renderCountdown();
            window.setInterval(renderCountdown, 1000);
        })();
    </script>
@endif
@endpush
