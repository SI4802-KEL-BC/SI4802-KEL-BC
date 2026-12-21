<?php

namespace App\Http\Controllers;

use App\Models\PengingatJadwal;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengingatJadwalController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $pengguna = $request->user();
        $pengingat = PengingatJadwal::query()
            ->with(['jadwal.category', 'jadwal.locations'])
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->orderBy('id_jadwal')
            ->get();

        if ($this->wantsJson($request)) {
            return response()->json(['data' => $pengingat]);
        }

        $jadwalAktif = Schedule::query()
            ->with(['category', 'locations' => fn (BelongsToMany $query) => $query
                ->where('lokasi_tempat_sampah.status', 'aktif')])
            ->where('status', 'aktif')
            ->where('kirim_pengingat', true)
            ->whereHas('category', fn ($query) => $query->where('status', 'aktif'))
            ->where(fn ($query) => $query
                ->whereNull('berlaku_sampai')
                ->orWhereDate('berlaku_sampai', '>=', now('Asia/Jakarta')->toDateString()))
            ->orderBy('jam_angkut')
            ->get();
        $sekarang = CarbonImmutable::now('Asia/Jakarta');
        $tanggalPengangkutan = $jadwalAktif->mapWithKeys(fn (Schedule $jadwal): array => [
            $jadwal->id_jadwal => $this->tanggalPengangkutanUntukDitampilkan($jadwal, $sekarang),
        ])->filter(fn (array $tanggalInfo): bool => $tanggalInfo['tanggal'] !== null);
        $jadwalAktif = $jadwalAktif
            ->filter(fn (Schedule $jadwal): bool => $tanggalPengangkutan->has($jadwal->id_jadwal))
            ->values();

        return view('pengingat.index', [
            'jadwalAktif' => $jadwalAktif,
            'pengingatSaya' => $pengingat->keyBy('id_jadwal'),
            'tanggalPengangkutan' => $tanggalPengangkutan,
        ]);
    }

    public function simpan(Request $request): RedirectResponse|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_jadwal' => [
                'required',
                'integer',
                Rule::exists('jadwal_pengangkutan', 'id_jadwal')
                    ->where('status', 'aktif')
                    ->where('kirim_pengingat', true),
            ],
            'waktu_pengingat' => ['required', 'date_format:H:i'],
            'aktif' => ['required', 'boolean'],
        ], [
            'id_jadwal.exists' => 'Jadwal tidak tersedia atau tidak menerima pengingat.',
            'waktu_pengingat.required' => 'Waktu pengingat wajib dipilih.',
            'waktu_pengingat.date_format' => 'Format waktu pengingat tidak valid.',
        ]);
        $validator->after(function ($validator) use ($request): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $jamAngkut = Schedule::query()
                ->where('id_jadwal', $request->integer('id_jadwal'))
                ->value('jam_angkut');

            if ($jamAngkut !== null && $request->string('waktu_pengingat')->toString().':00' >= $jamAngkut) {
                $validator->errors()->add('waktu_pengingat', 'Waktu pengingat harus sebelum jam pengangkutan.');
            }
        });

        if ($validator->fails()) {
            if ($this->wantsJson($request)) {
                return response()->json(['message' => 'Data pengingat tidak valid.', 'errors' => $validator->errors()], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $pengingat = PengingatJadwal::updateOrCreate(
            [
                'id_pengguna' => $request->user()->id_pengguna,
                'id_jadwal' => $data['id_jadwal'],
            ],
            [
                'waktu_pengingat' => $data['waktu_pengingat'].':00',
                'aktif' => (bool) $data['aktif'],
            ],
        );

        if ($this->wantsJson($request)) {
            return response()->json(['data' => $pengingat->load(['jadwal.category', 'jadwal.locations'])]);
        }

        return redirect()->route('pengingat.index')->with('success', 'Pengaturan pengingat berhasil disimpan.');
    }

    private function wantsJson(Request $request): bool
    {
        return $request->is('api/*') || $request->expectsJson();
    }

    /**
     * @return array{tanggal: ?CarbonImmutable, sudahLewat: bool}
     */
    private function tanggalPengangkutanUntukDitampilkan(Schedule $jadwal, CarbonImmutable $sekarang): array
    {
        if ($jadwal->berlaku_mulai === null) {
            return ['tanggal' => null, 'sudahLewat' => false];
        }

        $tanggalMulai = CarbonImmutable::parse($jadwal->berlaku_mulai->format('Y-m-d'), 'Asia/Jakarta')
            ->startOfDay();
        $tanggalSelesai = $jadwal->berlaku_sampai === null
            ? null
            : CarbonImmutable::parse($jadwal->berlaku_sampai->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();

        if ($tanggalSelesai !== null && $tanggalSelesai->lessThan($tanggalMulai)) {
            return ['tanggal' => null, 'sudahLewat' => false];
        }

        if ($jadwal->pola === 'sekali') {
            $waktuPengangkutan = CarbonImmutable::parse(
                $tanggalMulai->toDateString().' '.$jadwal->jam_angkut,
                'Asia/Jakarta',
            );

            return $waktuPengangkutan->greaterThan($sekarang)
                ? ['tanggal' => $tanggalMulai, 'sudahLewat' => false]
                : ['tanggal' => null, 'sudahLewat' => false];
        }

        $intervalHari = match ($jadwal->pola) {
            'mingguan' => 7,
            'siklus' => $jadwal->interval_hari,
            default => null,
        };

        if ($intervalHari === null || $intervalHari < 1) {
            return ['tanggal' => null, 'sudahLewat' => false];
        }

        $tanggalHariIni = $sekarang->startOfDay();
        $tanggalKandidat = $tanggalHariIni->greaterThan($tanggalMulai) ? $tanggalHariIni : $tanggalMulai;

        for ($offset = 0; $offset <= $intervalHari; $offset++) {
            $tanggal = $tanggalKandidat->addDays($offset);

            if ($tanggalSelesai !== null && $tanggal->greaterThan($tanggalSelesai)) {
                break;
            }

            if (! $this->adalahTanggalPengangkutan($jadwal, $tanggalMulai, $tanggal, $tanggalSelesai)) {
                continue;
            }

            $waktuPengangkutan = CarbonImmutable::parse(
                $tanggal->toDateString().' '.$jadwal->jam_angkut,
                'Asia/Jakarta',
            );

            if ($waktuPengangkutan->greaterThan($sekarang)) {
                return ['tanggal' => $tanggal, 'sudahLewat' => false];
            }
        }

        return ['tanggal' => null, 'sudahLewat' => false];
    }

    private function adalahTanggalPengangkutan(
        Schedule $jadwal,
        CarbonImmutable $tanggalMulai,
        CarbonImmutable $tanggal,
        ?CarbonImmutable $tanggalSelesai,
    ): bool {
        if ($tanggal->lessThan($tanggalMulai) || ($tanggalSelesai !== null && $tanggal->greaterThan($tanggalSelesai))) {
            return false;
        }

        return match ($jadwal->pola) {
            'mingguan' => $jadwal->hari === [
                'minggu',
                'senin',
                'selasa',
                'rabu',
                'kamis',
                'jumat',
                'sabtu',
            ][$tanggal->dayOfWeek],
            'siklus' => $jadwal->interval_hari !== null
                && $jadwal->hari_ke !== null
                && (int) $tanggalMulai->diffInDays($tanggal) % $jadwal->interval_hari === $jadwal->hari_ke - 1,
            'sekali' => $tanggalMulai->isSameDay($tanggal),
            default => false,
        };
    }
}
