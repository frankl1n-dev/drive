<?php

namespace Frankl1nDev\Drive\Tests\Fixtures;

use Frankl1nDev\Drive\Concerns\HasDrive;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasDrive;

    protected $table = 'drive_test_users';
}
