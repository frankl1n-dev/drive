<?php

namespace Frankl1nDev\Drive\Tests\Fixtures;

use Frankl1nDev\Drive\Concerns\HasDrive;
use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    use HasDrive;

    protected $table = 'drive_test_users';
}
