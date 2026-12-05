<?php

namespace Tests;

use App\Modules\ModuleManager;
use App\Support\Hooks;
use App\Support\Install;
use App\Support\Settings;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Tests run in the source folder of the copy people use: they write into no log of it
        config(['logging.channels.security' => ['driver' => 'monolog', 'handler' => \Monolog\Handler\NullHandler::class]]);
        @mkdir(dirname(Install::marker()), 0777, true);
        Settings::forget();
    }

    protected function tearDown(): void
    {
        @unlink(Install::marker());
        @unlink(base_path(config('argus.modules_state')));
        @unlink(config('argus.modules_state'));
        Settings::forget();
        parent::tearDown();
    }

    /** The site as it is after the setup wizard. */
    protected function installed(): void
    {
        Install::finish();
        Settings::forget();
    }
}
