<?php

namespace Frankl1nDev\Drive\Tests;

use Frankl1nDev\Drive\DriveServiceProvider;
use Frankl1nDev\Drive\Facades\Drive;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    private Migration $migration;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        Schema::create('drive_test_users', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        $this->migration = include __DIR__.'/../database/migrations/create_drive_tables.php.stub';
        $this->migration->up();

        $this->beforeApplicationDestroyed(function () {
            $this->migration->down();
            Schema::drop('drive_test_users');
        });
    }

    protected function getPackageProviders($app)
    {
        return [
            DriveServiceProvider::class,
        ];
    }

    protected function defineRoutes($router)
    {
        Route::middleware('web')->group(function () {
            Route::get('/login', fn () => 'connexion')->name('login');
            Route::prefix('drive')->middleware('auth')->group(fn () => Drive::routes());
            Route::prefix('s')->group(fn () => Drive::shareRoutes());
        });
    }

    public function getEnvironmentSetUp($app)
    {
        config()->set('database.default', env('DRIVE_TEST_CONNECTION', 'testing'));
        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        config()->set('cache.default', 'array');
        config()->set('session.driver', 'array');
        config()->set('database.connections.testing.foreign_key_constraints', true);
    }
}
