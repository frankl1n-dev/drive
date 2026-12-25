<?php

namespace Frankl1nDev\Drive;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class DriveServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('drive')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_drive_tables');
    }
}
