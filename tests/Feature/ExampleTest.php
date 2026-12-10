<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guests_see_landing_page_and_protected_routes_redirect_to_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Platform studio')->assertSee('poster-kota-lama.jpg');
        $this->get('/modul/campaigns')->assertRedirect('/masuk');
        $this->get('/masuk')->assertOk()->assertSee('Masuk ke studio');
    }
}
