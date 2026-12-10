<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ProxySchemeTest extends TestCase
{
    private function registerProbe(): void
    {
        Route::middleware('web')->get('/_test/proxy-scheme', fn () => [
            'asset' => asset('css/vexe.css'),
            'login' => route('login'),
        ]);
    }

    public function test_local_tunnel_generates_https_assets_and_routes(): void
    {
        $this->registerProbe();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://example.test/_test/proxy-scheme')
            ->assertOk()
            ->assertJsonPath('asset', 'https://example.test/css/vexe.css')
            ->assertJsonPath('login', 'https://example.test/account/login');
    }

    public function test_direct_local_http_keeps_http_urls(): void
    {
        $this->registerProbe();
        $this->get('http://localhost/_test/proxy-scheme')
            ->assertOk()
            ->assertJsonPath('asset', 'http://localhost/css/vexe.css');
    }

    public function test_remote_clients_cannot_spoof_the_forwarded_scheme(): void
    {
        $this->registerProbe();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeader('X-Forwarded-Proto', 'https')
            ->get('http://example.test/_test/proxy-scheme')
            ->assertOk()
            ->assertJsonPath('asset', 'http://example.test/css/vexe.css');
    }
}
