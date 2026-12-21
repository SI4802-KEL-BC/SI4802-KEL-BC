<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pengingat Jadwal | PilahKu</title>
    <style>
        :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#17221d;background:#f5f7f5;font-synthesis:none}
        *{box-sizing:border-box}body{margin:0}button,input{font:inherit}.wrap{max-width:880px;margin:36px auto;padding:0 18px 40px}h1{font-size:28px;margin:0 0 8px;letter-spacing:-.04em}.intro{color:#718078;margin:0 0 22px;font-size:14px}.notice{padding:12px 15px;background:#e8f5ec;border:1px solid #c4e3cd;border-radius:10px;color:#286b42;margin-bottom:14px;font-size:13px}.card{background:white;border:1px solid #e4e9e5;border-radius:14px;padding:18px;margin-bottom:12px;box-shadow:0 3px 14px #253c2c08}.card-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}.card h2{font-size:16px;margin:0 0 5px}.details{font-size:12px;color:#6c7971;line-height:1.6}.schedule-date{display:inline-flex;gap:5px;align-items:center;margin-top:7px;padding:4px 8px;border-radius:20px;background:#eaf5ed;color:#286b42;font-size:11px;font-weight:600}.schedule-date.past{background:#f0f1f0;color:#6b756e}.form-row{display:flex;align-items:end;gap:12px;margin-top:15px;flex-wrap:wrap}.field{display:grid;gap:5px}.field label,.toggle{font-size:12px;font-weight:650;color:#43564a}.field input{border:1px solid #dce4de;border-radius:8px;padding:9px 10px}.toggle{display:flex;align-items:center;gap:8px;min-height:39px;padding:7px 10px;border:1px solid #dce4de;border-radius:8px;background:#f8faf8;cursor:pointer}.toggle input{width:18px;height:18px;margin:0;accent-color:#20764b;cursor:pointer}.primary{border:0;background:#20764b;color:white;padding:10px 14px;border-radius:8px;font-weight:650;cursor:pointer}.empty{padding:22px;background:#fff;border:1px solid #e4e9e5;border-radius:12px;color:#718078}.error{color:#9f3b2d;font-size:12px}@media(max-width:600px){.wrap{margin:24px auto}.card-head{display:block}.form-row{align-items:stretch}.field{flex:1}.primary{width:100%}}
    </style>
</head>
<body>
@include('partials.nav-global')
<main class="wrap">
    <h1>Pengingat Jadwal</h1>
    <p class="intro">Atur waktu pengingat sebelum jam pengangkutan. Pengingat dikirim ke email kampus yang terdaftar pada akun Anda.</p>

    @if (session('success'))
        <p class="notice" id="pengingat-success" role="status">{{ session('success') }}</p>
        <script>
            window.setTimeout(() => document.getElementById('pengingat-success')?.remove(), 3000);
        </script>
    @endif

    @if ($jadwalAktif->isEmpty())
        <p class="empty">Belum ada jadwal pengangkutan aktif.</p>
    @else
        @foreach ($jadwalAktif as $jadwal)
            @php($pengingat = $pengingatSaya->get($jadwal->id_jadwal))
            @php($tanggalInfo = $tanggalPengangkutan->get($jadwal->id_jadwal))
            <section class="card" aria-labelledby="jadwal-{{ $jadwal->id_jadwal }}">
                <div class="card-head">
                    <div>
                        <h2 id="jadwal-{{ $jadwal->id_jadwal }}">{{ $jadwal->category->nama_kategori }}</h2>
                        <div class="schedule-date {{ $tanggalInfo['sudahLewat'] ? 'past' : '' }}">
                            @if ($tanggalInfo['tanggal'] !== null)
                                {{ $tanggalInfo['sudahLewat'] ? 'Pengangkutan sudah lewat' : 'Pengangkutan' }}:
                                {{ $tanggalInfo['tanggal']->format('d/m/Y') }}
                            @else
                                Tanggal pengangkutan belum tersedia
                            @endif
                        </div>
                        <div class="details">
                            {{ $jadwal->semua_area ? 'Semua area' : ($jadwal->locations->pluck('nama_lokasi')->implode(', ') ?: 'Semua titik') }}
                            · Pengangkutan pukul {{ substr($jadwal->jam_angkut, 0, 5) }}
                        </div>
                    </div>
                </div>
                <form class="form-row" method="POST" action="{{ route('pengingat.simpan') }}">
                    @csrf
                    <input type="hidden" name="id_jadwal" value="{{ $jadwal->id_jadwal }}">
                    <div class="field">
                        <label for="waktu-{{ $jadwal->id_jadwal }}">Waktu pengingat</label>
                        <input id="waktu-{{ $jadwal->id_jadwal }}" type="time" name="waktu_pengingat"
                               max="{{ substr($jadwal->jam_angkut, 0, 5) }}"
                               aria-invalid="{{ $errors->has('waktu_pengingat') && old('id_jadwal') == $jadwal->id_jadwal ? 'true' : 'false' }}"
                               oninvalid="this.setCustomValidity(this.validity.valueMissing ? 'Pilih waktu pengingat.' : 'Pengingat harus sebelum {{ substr($jadwal->jam_angkut, 0, 5) }}.')"
                               oninput="this.setCustomValidity('')"
                               value="{{ old('id_jadwal') == $jadwal->id_jadwal ? old('waktu_pengingat') : substr($pengingat?->waktu_pengingat ?? '', 0, 5) }}" required>
                        <span class="details">Harus sebelum pukul {{ substr($jadwal->jam_angkut, 0, 5) }}.</span>
                        @if ($errors->has('waktu_pengingat') && old('id_jadwal') == $jadwal->id_jadwal)
                            <span class="error">{{ $errors->first('waktu_pengingat') }}</span>
                        @endif
                    </div>
                    <label class="toggle">
                        <input type="hidden" name="aktif" value="0">
                        <input type="checkbox" name="aktif" value="1" @checked(old('id_jadwal') == $jadwal->id_jadwal ? old('aktif') : ($pengingat?->aktif ?? true))>
                        Aktifkan pengingat
                    </label>
                    <button class="primary" type="submit">Simpan pengaturan</button>
                </form>
            </section>
        @endforeach
    @endif

    @error('id_jadwal')<p class="error">{{ $message }}</p>@enderror
    @error('aktif')<p class="error">{{ $message }}</p>@enderror
</main>
</body>
</html>
