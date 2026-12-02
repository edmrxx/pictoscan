<?php

namespace Tests\Feature\Deploy;

use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Phase 4: settings for the Coolify deploy (proxy, HTTPS, headers, health
 * check, scheduler). No database and no network are needed.
 */
class ProductionSettingsTest extends TestCase
{
    private const PROXY_IP = '10.0.1.5';

    private const CLIENT_IP = '203.0.113.50';

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/request-info', fn (Request $request) => [
            'secure' => $request->isSecure(),
            'ip' => $request->ip(),
            'host' => $request->getHost(),
        ]);
    }

    public function test_health_check_returns_200_without_login(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_forwarded_headers_from_the_proxy_are_trusted(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => self::PROXY_IP])
            ->withHeaders([
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-For' => self::CLIENT_IP,
                'X-Forwarded-Host' => 'scan.example.com',
                'X-Forwarded-Port' => '443',
            ])
            ->get('/_test/request-info')
            ->assertOk()
            ->assertExactJson([
                'secure' => true,
                'ip' => self::CLIENT_IP,
                'host' => 'scan.example.com',
            ]);
    }

    public function test_a_fake_ip_from_the_client_is_not_used(): void
    {
        // The client sends a fake X-Forwarded-For. The proxy adds the real
        // client IP at the end. Laravel must use the real one.
        $this->withServerVariables(['REMOTE_ADDR' => self::PROXY_IP])
            ->withHeaders(['X-Forwarded-For' => '1.2.3.4, '.self::CLIENT_IP])
            ->get('/_test/request-info')
            ->assertOk()
            ->assertJsonPath('ip', self::CLIENT_IP);
    }

    public function test_production_sends_noindex_and_hsts_on_secure_requests(): void
    {
        $this->app['env'] = 'production';

        $this->get('https://localhost/up')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_production_does_not_send_hsts_on_plain_http(): void
    {
        $this->app['env'] = 'production';

        $this->get('http://localhost/up')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_testing_environment_has_no_production_headers(): void
    {
        $this->get('https://localhost/up')
            ->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertHeaderMissing('Strict-Transport-Security')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_production_with_https_app_url_makes_https_links(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://scan.example.com']);

        (new AppServiceProvider($this->app))->forceHttpsInProduction();

        $this->assertStringStartsWith('https://', URL::to('/login'));
    }

    public function test_local_environment_does_not_force_https(): void
    {
        $this->app['env'] = 'local';
        config(['app.url' => 'https://scan.example.com']);

        (new AppServiceProvider($this->app))->forceHttpsInProduction();

        $this->assertStringStartsWith('http://', URL::to('/login'));
    }

    public function test_invoice_scan_prune_is_scheduled(): void
    {
        Artisan::call('schedule:list');

        $this->assertStringContainsString('invoice-scan:prune', Artisan::output());
    }

    public function test_robots_txt_blocks_all_robots(): void
    {
        $robots = (string) file_get_contents(public_path('robots.txt'));

        $this->assertMatchesRegularExpression('/^User-agent:\s*\*\s*$/m', $robots);
        $this->assertMatchesRegularExpression('#^Disallow:\s*/\s*$#m', $robots);
    }
}
