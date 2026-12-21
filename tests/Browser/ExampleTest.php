<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleTest extends DuskTestCase
{
    /**
     * Beranda PilahKu bisa dibuka tanpa login.
     * (Sebelumnya masih bawaan Laravel yang mencari teks "Let's get started" dari halaman welcome.)
     */
    public function test_basic_example(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->waitForText('Pilah sampah dengan cara yang tepat.');
        });
    }
}
