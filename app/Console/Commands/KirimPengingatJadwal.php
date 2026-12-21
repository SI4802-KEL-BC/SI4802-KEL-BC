<?php

namespace App\Console\Commands;

use App\Models\PengingatJadwal;
use App\Models\Schedule;
use App\Notifications\PengingatJadwalNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class KirimPengingatJadwal extends Command
{
    protected $signature = 'pengingat-jadwal:kirim';

    protected $description = 'Kirim pengingat email untuk jadwal pengangkutan yang akan berlangsung';

    public function handle(): int
    {
        $sekarang = now('Asia/Jakarta');
        $jamPengingat = $sekarang->format('H:i:00');
        $idJadwalAktif = Schedule::lihatJadwal($sekarang->toDateString())
            ->where('kirim_pengingat', true)
            ->modelKeys();

        $pengingat = PengingatJadwal::query()
            ->with(['pengguna', 'jadwal.category', 'jadwal.locations'])
            ->where('aktif', true)
            ->where('waktu_pengingat', $jamPengingat)
            ->whereIn('id_jadwal', $idJadwalAktif)
            ->get();

        foreach ($pengingat as $item) {
            try {
                $item->pengguna->notify(new PengingatJadwalNotification($item));
            } catch (Throwable $exception) {
                Log::error('Pengiriman pengingat jadwal gagal.', [
                    'id_pengingat' => $item->id_pengingat,
                    'id_pengguna' => $item->id_pengguna,
                    'id_jadwal' => $item->id_jadwal,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        return self::SUCCESS;
    }
}
