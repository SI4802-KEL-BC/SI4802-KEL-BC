<?php

namespace App\Notifications;

use App\Models\PengingatJadwal;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PengingatJadwalNotification extends Notification
{
    public function __construct(public readonly PengingatJadwal $pengingat) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $jadwal = $this->pengingat->jadwal->loadMissing(['category', 'locations']);
        $lokasi = $jadwal->semua_area
            ? 'Semua area'
            : $jadwal->locations->pluck('nama_lokasi')->implode(', ');
        $tanggal = now('Asia/Jakarta')->toDateString();

        return (new MailMessage)
            ->subject('Pengingat jadwal pengangkutan sampah')
            ->greeting('Halo, '.($notifiable->nama_lengkap ?? 'Pengguna').'!')
            ->line('Jadwal pengangkutan sampah akan berlangsung hari ini.')
            ->line('Kategori: '.($jadwal->category->nama_kategori ?? '-'))
            ->line('Titik/lokasi: '.($lokasi !== '' ? $lokasi : 'Semua titik'))
            ->line('Jam pengangkutan: '.substr($jadwal->jam_angkut, 0, 5))
            ->action('Lihat jadwal', route('schedules.public', ['tanggal' => $tanggal]));
    }
}
