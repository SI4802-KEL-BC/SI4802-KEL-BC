<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use Tests\Browser\BrowserLambat;

abstract class DuskTestCase extends BaseTestCase
{
    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            static::startChromeDriver(['--port=9515']);
        }
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
            // Tanpa ini Chrome memunculkan popup "simpan/periksa kata sandi" setelah login,
            // dan ketikan pada test berikutnya masuk ke popup, bukan ke form.
            '--disable-features=PasswordLeakDetection,PasswordCheck,PasswordManagerOnboarding',
            '--password-store=basic',
            // Paksa bahasa Indonesia supaya <input type="time"> memakai format 24 jam.
            // Di Chrome berbahasa Inggris (AS) muncul kolom AM/PM yang kosong saat test mengetik "07:00",
            // sehingga form dianggap belum lengkap dan tidak pernah terkirim.
            '--lang=id-ID',
            '--no-first-run',
            '--no-default-browser-check',
        ])->when(filter_var(env('DUSK_CHROME_COMPAT', false), FILTER_VALIDATE_BOOLEAN), function (Collection $items) {
            // Opsional: untuk laptop yang Chrome-nya gagal dibuka oleh Dusk (masalah GPU/sandbox).
            // Isi DUSK_CHROME_COMPAT=true di .env.dusk.local. Bawaannya mati karena di mode berjendela
            // opsi ini membuat Chrome lambat dan kadang tertutup sendiri di tengah test.
            return $items->merge(['--disable-gpu', '--disable-gpu-sandbox', '--no-sandbox']);
        })->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        $options->setExperimentalOption('prefs', [
            'credentials_enable_service' => false,
            'profile.password_manager_enabled' => false,
            'profile.password_manager_leak_detection' => false,
            'intl.accept_languages' => 'id-ID,id',
        ]);

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }

    /**
     * Pakai BrowserLambat supaya jalannya test bisa diperlambat untuk ditonton.
     * Kecepatan diatur DUSK_SLOW_MS dan DUSK_SLOW_TYPE_MS (lihat tests/Browser/BrowserLambat.php).
     */
    protected function newBrowser($driver)
    {
        // Bawaan lambat (700 ms per aksi, 60 ms per huruf) supaya enak ditonton.
        // Isi DUSK_SLOW_MS=0 dan DUSK_SLOW_TYPE_MS=0 di .env.dusk.local untuk kecepatan normal.
        BrowserLambat::$jeda = max(0, (int) env('DUSK_SLOW_MS', 700));
        BrowserLambat::$jedaKetik = max(0, (int) env('DUSK_SLOW_TYPE_MS', 60));

        return new BrowserLambat($driver);
    }

    /**
     * Kosongkan tab setelah tiap test. Halaman seperti Pindai dan Detail Aktivitas memeriksa status secara berkala;
     * bila dibiarkan terbuka, permintaan itu bisa sampai setelah database dikosongkan untuk test berikutnya dan
     * mengganti cookie login test tersebut.
     */
    protected function tearDown(): void
    {
        foreach (static::$browsers as $browser) {
            try {
                $browser->driver->navigate()->to('about:blank');
            } catch (\Throwable) {
                // Jendela sudah tertutup: tidak ada yang perlu dikosongkan.
            }
        }

        parent::tearDown();
    }
}
