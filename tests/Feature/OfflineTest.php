<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfflineTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_worker_and_offline_page_are_static_files(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("'/offline.html'", $sw);

        // Every file the service worker pre-caches must exist, or install fails.
        preg_match('/const SHELL_URLS = \[(.*?)\];/s', $sw, $m);
        preg_match_all("/'([^']+)'/", $m[1], $urls);
        $this->assertNotEmpty($urls[1]);
        foreach ($urls[1] as $url) {
            $this->assertFileExists(public_path(ltrim($url, '/')), $url);
        }

        $offline = file_get_contents(public_path('offline.html'));
        $this->assertStringContainsString("You're offline", $offline);
    }

    public function test_app_pages_register_the_service_worker_and_show_an_offline_banner(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk()->assertSee('offline-bar', false);
        $this->assertStringContainsString("register('/sw.js'", file_get_contents(public_path('js/app.js')));
    }
}
