<?php

namespace Tests\Feature\Solar;

use App\Models\ServiceRequest;
use Database\Seeders\ShowcaseSeeder;

/**
 * Os exemplos só entram online com autorização explícita (SEED_SHOWCASE=1).
 */
class ShowcaseSeederGuardTest extends FieldServiceTestCase
{
    public function test_showcase_does_nothing_in_production_without_the_flag()
    {
        $this->app['env'] = 'production';
        putenv('SEED_SHOWCASE');

        app(ShowcaseSeeder::class)->run();

        $this->assertSame(0, ServiceRequest::withoutGlobalScopes()->count());
    }
}
