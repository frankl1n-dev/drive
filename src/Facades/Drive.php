<?php

namespace Frankl1nDev\Drive\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Frankl1nDev\Drive\OwnerDrive for(\Illuminate\Database\Eloquent\Model $owner)
 * @method static void routes()
 * @method static void shareRoutes()
 *
 * @see \Frankl1nDev\Drive\Drive
 */
class Drive extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Frankl1nDev\Drive\Drive::class;
    }
}
