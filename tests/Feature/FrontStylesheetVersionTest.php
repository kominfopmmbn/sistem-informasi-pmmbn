<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontStylesheetVersionTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_stylesheet_is_versioned_so_browsers_reload_it_after_deploy(): void
    {
        $version = filemtime(public_path('assets-front-pages/css/style.css'));

        $this->get(route('about.member-activation.index'))
            ->assertOk()
            ->assertSee('assets-front-pages/css/style.css?v='.$version, false);
    }
}
