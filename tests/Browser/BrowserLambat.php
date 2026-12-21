<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;

/**
 * Browser Dusk yang bisa diperlambat supaya jalannya test enak ditonton di jendela Chrome.
 *
 * Diatur di .env.dusk.local (php artisan dusk memuat ulang file itu dan menimpa nilai dari terminal):
 *   DUSK_SLOW_MS       jeda (milidetik) setelah setiap aksi: buka halaman, klik, tekan tombol, isi form
 *   DUSK_SLOW_TYPE_MS  jeda (milidetik) antar huruf saat mengetik
 * Bawaan: 700 dan 60 (lambat). Nilai 0 = kecepatan normal.
 */
class BrowserLambat extends Browser
{
    public static int $jeda = 0;

    public static int $jedaKetik = 0;

    /** Berhenti sebentar setelah satu aksi, hanya bila mode lambat aktif. */
    protected function jedaSetelahAksi(): static
    {
        if (static::$jeda > 0) {
            parent::pause(static::$jeda);
        }

        return $this;
    }

    public function visit($url)
    {
        parent::visit($url);

        return $this->jedaSetelahAksi();
    }

    /**
     * Gulir elemen ke tengah layar sebelum diklik. Tanpa ini elemen bisa berada tepat di bawah
     * header yang menempel di atas halaman, sehingga klik mengenai header (ElementClickIntercepted).
     */
    protected function gulirKeTengah($elemen): void
    {
        try {
            $this->driver->executeScript("arguments[0].scrollIntoView({ block: 'center', inline: 'nearest' });", [$elemen]);
        } catch (\Throwable) {
            // Elemen belum ada: biarkan aksi aslinya yang melaporkan kesalahan.
        }
    }

    public function click($selector = null)
    {
        if ($selector !== null) {
            try {
                $this->gulirKeTengah($this->resolver->findOrFail($selector));
            } catch (\Throwable) {
                // Selector tidak ditemukan: parent::click akan melaporkan kesalahannya.
            }
        }

        parent::click($selector);

        return $this->jedaSetelahAksi();
    }

    public function clickLink($link, $element = 'a')
    {
        parent::clickLink($link, $element);

        return $this->jedaSetelahAksi();
    }

    public function press($button)
    {
        try {
            $this->gulirKeTengah($this->resolver->resolveForButtonPress($button));
        } catch (\Throwable) {
            // Tombol tidak ditemukan: parent::press akan melaporkan kesalahannya.
        }

        parent::press($button);

        return $this->jedaSetelahAksi();
    }

    /** Mengetik huruf demi huruf bila DUSK_SLOW_TYPE_MS diisi. */
    public function type($field, $value)
    {
        if (static::$jedaKetik > 0) {
            parent::typeSlowly($field, $value, static::$jedaKetik);
        } else {
            parent::type($field, $value);
        }

        return $this->jedaSetelahAksi();
    }

    public function select($field, $value = null)
    {
        parent::select($field, $value);

        return $this->jedaSetelahAksi();
    }

    public function check($field, $value = null)
    {
        parent::check($field, $value);

        return $this->jedaSetelahAksi();
    }

    public function acceptDialog()
    {
        parent::acceptDialog();

        return $this->jedaSetelahAksi();
    }

    public function dismissDialog()
    {
        parent::dismissDialog();

        return $this->jedaSetelahAksi();
    }
}
