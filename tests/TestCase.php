<?php

namespace Frankl1nDev\Drive\Tests;

use Frankl1nDev\Drive\DriveServiceProvider;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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

    public function getEnvironmentSetUp($app)
    {
        config()->set('database.default', env('DRIVE_TEST_CONNECTION', 'testing'));
        config()->set('database.connections.testing.foreign_key_constraints', true);
    }
}
