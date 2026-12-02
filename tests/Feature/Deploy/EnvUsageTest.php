<?php

namespace Tests\Feature\Deploy;

use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * After "php artisan config:cache", env() returns null outside config/.
 * So no code outside config/ may call env().
 */
class EnvUsageTest extends TestCase
{
    public function test_no_file_outside_config_calls_env(): void
    {
        $finder = Finder::create()
            ->files()
            ->name('*.php')
            ->in(array_map(base_path(...), ['app', 'bootstrap', 'database', 'routes', 'resources/views']))
            ->exclude('cache');

        $found = [];

        foreach ($finder as $file) {
            foreach (preg_split('/\R/', $file->getContents()) as $number => $line) {
                // env( but not getenv(, ->env( or ::env(
                if (preg_match('/(?<![\w$>:])env\s*\(/', $line)) {
                    $found[] = $file->getRelativePathname().':'.($number + 1);
                }
            }
        }

        $this->assertSame([], $found, 'env() is called outside config/: '.implode(', ', $found));
    }
}
