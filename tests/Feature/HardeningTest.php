<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
    }

    public function test_errors_use_the_fintrack_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Back to dashboard')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_app_can_be_installed_on_a_phone(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}", $icon['src']);
        }
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
        $this->get('/login')->assertSee('manifest.webmanifest', false);
    }

    public function test_offline_page_is_ready_for_an_android_app(): void
    {
        $this->assertFileExists(public_path('offline.html'));
        $worker = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('offline.html', $worker);
        $this->assertStringNotContainsString('cache.put', $worker, 'Financial pages must never be cached.');
        $this->get('/login')->assertSee("navigator.serviceWorker.register(", false)->assertSee('sw.js', false);
    }
}
