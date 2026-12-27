<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_forwarded_headers_are_used_only_from_configured_proxies(): void
    {
        Route::get('/_uji-proxy', fn () => request()->ip().' '.(request()->isSecure() ? 'https' : 'http'));
        $headers = ['X-Forwarded-For' => '203.0.113.9', 'X-Forwarded-Proto' => 'https'];

        $this->get('/_uji-proxy', $headers)->assertSee('127.0.0.1 http');

        config(['trustedproxy.proxies' => '10.0.0.1, 127.0.0.1']);
        $this->get('/_uji-proxy', $headers)->assertSee('203.0.113.9 https');
    }
}
