<?php

namespace App\Http\Controllers;

use App\Models\PengingatJadwal;
use App\Models\Schedule;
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

        return view('pengingat.index', [
            'jadwalAktif' => $jadwalAktif,
            'pengingatSaya' => $pengingat->keyBy('id_jadwal'),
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
}
