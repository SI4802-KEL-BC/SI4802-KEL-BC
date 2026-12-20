<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PublicScheduleController extends Controller
{
    public function index(Request $request): View|Response
    {
        try {
            return view('schedules.public', $this->pageData($request));
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('schedules.load-error', status: 500);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function pageData(Request $request): array
    {
        $validator = Validator::make($request->query(), [
            'tanggal' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'lokasi' => ['sometimes', 'nullable', 'integer', 'exists:lokasi_tempat_sampah,id_lokasi,status,aktif'],
        ], [
            'tanggal.date_format' => 'Format tanggal tidak valid. Pilih tanggal lain.',
            'lokasi.exists' => 'Lokasi tidak tersedia. Pilih lokasi aktif.',
        ]);
        $filtersAreValid = $validator->passes();
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $tanggalDipilih = $filtersAreValid && $request->filled('tanggal');
        $tampilkanSemuaRiwayat = $filtersAreValid && ! $tanggalDipilih;
        $selectedDate = $tanggalDipilih
            ? CarbonImmutable::createFromFormat('!Y-m-d', $request->query('tanggal'), 'Asia/Jakarta')
            : $today;
        $locationId = $filtersAreValid && $request->filled('lokasi')
            ? (int) $request->query('lokasi')
            : null;

        $selectedSchedules = $locationId !== null && ! $tampilkanSemuaRiwayat
            ? Schedule::lihatJadwal($selectedDate->toDateString(), $locationId)
            : collect();
        $todaySchedules = $locationId === null
            ? collect()
            : Schedule::lihatJadwal($today->toDateString(), $locationId);
        $now = CarbonImmutable::now('Asia/Jakarta');
        $nextScheduleToday = $todaySchedules
            ->filter(fn (Schedule $schedule): bool => $schedule->jam_angkut >= $now->format('H:i:s'))
            ->sortBy('jam_angkut')
            ->first();
        $highlightSchedule = $nextScheduleToday ?? $todaySchedules->first();
        $countdownSeconds = null;

        if ($nextScheduleToday !== null) {
            $haulTime = CarbonImmutable::parse(
                $today->toDateString().' '.$nextScheduleToday->jam_angkut,
                'Asia/Jakarta',
            );
            $countdownSeconds = max(0, (int) $now->diffInSeconds($haulTime, false));
        }

        $weekStart = $today->startOfWeek(CarbonImmutable::SUNDAY);
        $weekdayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $weekDays = collect(range(0, 6))->map(function (int $offset) use (
            $weekStart,
            $weekdayNames,
            $locationId,
            $selectedDate,
            $tampilkanSemuaRiwayat,
            $today,
        ): array {
            $date = $weekStart->addDays($offset);
            $daySchedules = $locationId === null
                ? collect()
                : Schedule::lihatJadwal($date->toDateString(), $locationId);

            return [
                'date' => $date,
                'label' => $weekdayNames[$offset],
                'haulTimes' => $daySchedules
                    ->pluck('jam_angkut')
                    ->map(fn (string $haulTime): string => str_replace(':', '.', substr($haulTime, 0, 5)))
                    ->unique()
                    ->values()
                    ->all(),
                'selected' => ! $tampilkanSemuaRiwayat && $date->isSameDay($selectedDate),
                'today' => $date->isSameDay($today),
            ];
        });

        if ($locationId === null) {
            $rows = collect();
        } elseif ($tampilkanSemuaRiwayat) {
            $rows = collect($this->semuaRiwayatJadwal($locationId, $today, $now));
        } else {
            $rows = $selectedSchedules
                ->flatMap(fn (Schedule $schedule): array => $this->barisJadwal(
                    $schedule,
                    $locationId,
                    $selectedDate,
                    $today,
                    $now,
                ))
                ->values();
        }

        $monthNames = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
        $weekdayLong = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        return [
            'selectedDate' => $selectedDate,
            'tanggalDipilih' => $tanggalDipilih,
            'tampilkanSemuaRiwayat' => $tampilkanSemuaRiwayat,
            'today' => $today,
            'selectedLocationId' => $locationId,
            'selectedLocation' => $locationId === null ? null : Location::find($locationId),
            'locations' => Location::query()->where('status', 'aktif')->orderBy('nama_lokasi')->get(),
            'selectedSchedules' => $selectedSchedules,
            'todaySchedules' => $todaySchedules,
            'highlightSchedule' => $highlightSchedule,
            'countdownSeconds' => $countdownSeconds,
            'weekDays' => $weekDays,
            'rows' => $rows,
            'filterError' => $filtersAreValid ? null : $validator->errors()->first(),
            'monthNames' => $monthNames,
            'weekdayLong' => $weekdayLong,
        ];
    }

    /**
     * @return array<int, array{schedule: Schedule, date: CarbonImmutable, area: string, point: string, status: string}>
     */
    private function semuaRiwayatJadwal(int $locationId, CarbonImmutable $today, CarbonImmutable $now): array
    {
        $schedules = Schedule::query()
            ->with([
                'category',
                'locations' => fn ($query) => $query->where('lokasi_tempat_sampah.status', 'aktif'),
            ])
            ->where('status', 'aktif')
            ->whereHas('category', fn ($query) => $query->where('status', 'aktif'))
            ->where(fn ($query) => $query
                ->where('semua_area', true)
                ->orWhereHas('locations', fn ($query) => $query
                    ->where('lokasi_tempat_sampah.status', 'aktif')
                    ->where('lokasi_tempat_sampah.id_lokasi', $locationId)))
            ->orderBy('jam_angkut')
            ->get();
        $rows = [];

        foreach ($schedules as $schedule) {
            foreach ($this->tanggalRiwayatJadwal($schedule, $today) as $date) {
                foreach ($this->barisJadwal($schedule, $locationId, $date, $today, $now) as $row) {
                    $rows[] = $row;
                }
            }
        }

        usort($rows, function (array $firstRow, array $secondRow): int {
            if ($firstRow['status'] !== $secondRow['status']) {
                return $firstRow['status'] === 'Terjadwal' ? -1 : 1;
            }

            if ($firstRow['status'] === 'Terjadwal') {
                return $firstRow['date']->getTimestamp() <=> $secondRow['date']->getTimestamp()
                    ?: strcmp($firstRow['schedule']->jam_angkut, $secondRow['schedule']->jam_angkut);
            }

            return $secondRow['date']->getTimestamp() <=> $firstRow['date']->getTimestamp()
                ?: strcmp($firstRow['schedule']->jam_angkut, $secondRow['schedule']->jam_angkut);
        });

        return $rows;
    }

    /**
     * @return array<int, CarbonImmutable>
     */
    private function tanggalRiwayatJadwal(Schedule $schedule, CarbonImmutable $today): array
    {
        if ($schedule->berlaku_mulai === null) {
            return [];
        }

        $tanggalMulai = CarbonImmutable::parse($schedule->berlaku_mulai->format('Y-m-d'), 'Asia/Jakarta')
            ->startOfDay();
        $tanggalSelesai = $schedule->berlaku_sampai === null
            ? null
            : CarbonImmutable::parse($schedule->berlaku_sampai->format('Y-m-d'), 'Asia/Jakarta')->startOfDay();

        if ($tanggalSelesai !== null && $tanggalSelesai->lessThan($tanggalMulai)) {
            return [];
        }

        if ($schedule->pola === 'sekali') {
            return [$tanggalMulai];
        }

        $intervalHari = match ($schedule->pola) {
            'mingguan' => 7,
            'siklus' => $schedule->interval_hari,
            default => null,
        };

        if ($intervalHari === null || $intervalHari < 1) {
            return [];
        }

        $tanggalAkhirRiwayat = $tanggalSelesai ?? $today;
        $tanggalRiwayat = [];

        for ($date = $tanggalMulai; ! $date->greaterThan($tanggalAkhirRiwayat); $date = $date->addDay()) {
            if ($this->jadwalBerlakuPadaTanggal($schedule, $tanggalMulai, $date, $tanggalSelesai)) {
                $tanggalRiwayat[] = $date;
            }
        }

        if ($tanggalSelesai !== null) {
            return $tanggalRiwayat;
        }

        $tanggalKandidat = $today->addDay()->greaterThan($tanggalMulai)
            ? $today->addDay()
            : $tanggalMulai;

        for ($offset = 0; $offset < $intervalHari; $offset++) {
            $date = $tanggalKandidat->addDays($offset);

            if ($this->jadwalBerlakuPadaTanggal($schedule, $tanggalMulai, $date, null)) {
                $tanggalRiwayat[] = $date;

                break;
            }
        }

        return $tanggalRiwayat;
    }

    private function jadwalBerlakuPadaTanggal(
        Schedule $schedule,
        CarbonImmutable $tanggalMulai,
        CarbonImmutable $date,
        ?CarbonImmutable $tanggalSelesai,
    ): bool {
        if ($date->lessThan($tanggalMulai) || ($tanggalSelesai !== null && $date->greaterThan($tanggalSelesai))) {
            return false;
        }

        return match ($schedule->pola) {
            'mingguan' => $schedule->hari === [
                'minggu',
                'senin',
                'selasa',
                'rabu',
                'kamis',
                'jumat',
                'sabtu',
            ][$date->dayOfWeek],
            'siklus' => $schedule->interval_hari !== null
                && $schedule->hari_ke !== null
                && $schedule->interval_hari > 0
                && $schedule->hari_ke > 0
                && $schedule->hari_ke <= $schedule->interval_hari
                && (int) $tanggalMulai->diffInDays($date) % $schedule->interval_hari === $schedule->hari_ke - 1,
            'sekali' => $tanggalMulai->isSameDay($date),
            default => false,
        };
    }

    /**
     * @return array<int, array{schedule: Schedule, date: CarbonImmutable, area: string, point: string, status: string}>
     */
    private function barisJadwal(
        Schedule $schedule,
        int $locationId,
        CarbonImmutable $date,
        CarbonImmutable $today,
        CarbonImmutable $now,
    ): array {
        $locations = $schedule->semua_area
            ? collect([null])
            : $schedule->locations->where('id_lokasi', $locationId);
        $rows = [];

        foreach ($locations as $location) {
            $area = $location?->nama ?? 'Semua area';
            $point = 'Semua titik';

            if ($location !== null && preg_match('/^(.*)\s+([A-Z]\d+)$/u', $location->nama, $matches) === 1) {
                $area = $matches[1];
                $point = $matches[2];
            } elseif ($location !== null) {
                $point = $location->nama;
            }

            $status = 'Terjadwal';

            if ($date->lessThan($today) || (
                $date->isSameDay($today)
                && $schedule->jam_angkut < $now->format('H:i:s')
            )) {
                $status = 'Sudah diangkut';
            }

            $rows[] = [
                'schedule' => $schedule,
                'date' => $date,
                'area' => $area,
                'point' => $point,
                'status' => $status,
            ];
        }

        return $rows;
    }
}
