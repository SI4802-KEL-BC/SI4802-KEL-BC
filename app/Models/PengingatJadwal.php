<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengingatJadwal extends Model
{
    protected $table = 'pengingat_jadwal';

    protected $primaryKey = 'id_pengingat';

    public $timestamps = false;

    protected $fillable = ['id_pengguna', 'id_jadwal', 'waktu_pengingat', 'aktif'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'id_jadwal', 'id_jadwal');
    }

    public function aktifkan(): void
    {
        $this->update(['aktif' => true]);
    }

    public function nonaktifkan(): void
    {
        $this->update(['aktif' => false]);
    }
}
