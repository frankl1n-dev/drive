<?php

use Frankl1nDev\Drive\Tests\Fixtures\User;
use Frankl1nDev\Drive\Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(TestCase::class)->in(__DIR__);

function newUser(): User
{
    return tap(new User)->save();
}

function upload(string $name = 'note.txt', string $content = 'bonjour'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $content);
}

function storedCount(): int
{
    return count(Storage::disk('local')->allFiles());
}
