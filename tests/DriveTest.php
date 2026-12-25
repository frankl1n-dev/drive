<?php

use Frankl1nDev\Drive\Exceptions\DriveException;
use Frankl1nDev\Drive\Exceptions\InvalidDestination;
use Frankl1nDev\Drive\Exceptions\InvalidName;
use Frankl1nDev\Drive\Exceptions\NameAlreadyTaken;
use Frankl1nDev\Drive\Exceptions\NotOwned;
use Frankl1nDev\Drive\Facades\Drive;
use Frankl1nDev\Drive\Models\File;
use Frankl1nDev\Drive\Models\Folder;
use Frankl1nDev\Drive\Tests\Fixtures\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

beforeEach(function () {
    $this->user = newUser();
    $this->drive = Drive::for($this->user);
});

it('creates nested folders and lists them', function () {
    $docs = $this->drive->createFolder('Docs');
    $this->drive->createFolder('2026', $docs);

    expect($this->drive->folders()->pluck('name')->all())->toBe(['Docs'])
        ->and($this->user->drive()->folders($docs)->pluck('name')->all())->toBe(['2026']);
});

it('refuses an unsaved owner', fn () => Drive::for(new User))->throws(DriveException::class);

it('uploads without using the client name in the path', function () {
    $file = $this->drive->upload(upload('été.txt'));

    expect($file->name)->toBe('été.txt')
        ->and($file->size)->toBe(7)
        ->and($file->mime_type)->toBe('text/plain')
        ->and($file->path)->toMatch('#^drive/[0-9a-f-]{36}$#')
        ->and($file->toArray())->not->toHaveKeys(['path', 'disk']);
    Storage::disk('local')->assertExists($file->path, 'bonjour');
});

it('numbers uploads whose name is taken', function () {
    $names = collect(range(1, 3))->map(fn () => $this->drive->upload(upload())->name);

    expect($names->all())->toBe(['note.txt', 'note (1).txt', 'note (2).txt']);
});

it('keeps numbered names within the length limit', function () {
    $name = str_repeat('é', 251).'.txt';
    $this->drive->upload(upload(), name: $name);

    expect(mb_strlen($this->drive->upload(upload(), name: $name)->name))->toBe(255);
});

it('removes the stored file when the database insert fails', function () {
    File::creating(fn () => throw new RuntimeException('panne'));

    expect(fn () => $this->drive->upload(upload()))->toThrow(RuntimeException::class, 'panne')
        ->and(storedCount())->toBe(0);
});

it('downloads the content as an attachment', function () {
    $response = $this->drive->download($this->drive->upload(upload('été 100%.txt')));

    ob_start();
    $response->sendContent();

    expect(ob_get_clean())->toBe('bonjour')
        ->and($response->headers->get('content-disposition'))->toStartWith('attachment')->toContain(rawurlencode('été 100%.txt'))
        ->and($response->headers->get('x-content-type-options'))->toBe('nosniff');
});

it('rejects invalid names', function (string $name) {
    $this->drive->createFolder($name);
})->with(['', '  ', '.', '..', 'a/b', 'a\\b', "a\nb", "\xff", str_repeat('a', 256)])->throws(InvalidName::class);

it('renames items and refuses taken names', function () {
    $file = $this->drive->upload(upload('a.txt'));
    $this->drive->upload(upload('b.txt'));

    expect($this->drive->rename($file, 'c.txt')->fresh()->name)->toBe('c.txt')
        ->and($this->drive->rename($file, 'c.txt')->name)->toBe('c.txt')
        ->and(fn () => $this->drive->rename($file, 'b.txt'))->toThrow(NameAlreadyTaken::class);
});

it('moves items to a folder and back to the root', function () {
    $docs = $this->drive->createFolder('Docs');
    $file = $this->drive->upload(upload());

    $this->drive->move($file, $docs);
    expect($this->drive->files($docs))->toHaveCount(1)->and($this->drive->files())->toHaveCount(0);

    $this->drive->move($file, null);
    expect($this->drive->files())->toHaveCount(1);
});

it('refuses to move a folder into itself or a descendant', function () {
    $a = $this->drive->createFolder('a');
    $b = $this->drive->createFolder('b', $a);
    $c = $this->drive->createFolder('c', $b);

    expect(fn () => $this->drive->move($a, $a))->toThrow(InvalidDestination::class)
        ->and(fn () => $this->drive->move($a, $c))->toThrow(InvalidDestination::class);
});

it('trashes and restores a folder with its content only', function () {
    $a = $this->drive->createFolder('a');
    $b = $this->drive->createFolder('b', $a);
    $old = $this->drive->upload(upload('old.txt'), $b);
    $this->drive->upload(upload('keep.txt'), $b);

    $this->drive->trash($old);
    $this->drive->trash($a);

    expect($this->drive->folders())->toHaveCount(0)
        ->and(File::count())->toBe(0)
        ->and($this->drive->trashed()->pluck('name')->all())->toBe(['a', 'old.txt'])
        ->and(storedCount())->toBe(2);

    $this->drive->restore($a);

    expect($this->drive->files($b)->pluck('name')->all())->toBe(['keep.txt'])
        ->and($this->drive->trashed()->pluck('name')->all())->toBe(['old.txt']);
});

it('restores to the root when the folder is trashed, numbering taken names', function () {
    $a = $this->drive->createFolder('a');
    $file = $this->drive->upload(upload(), $a);
    $this->drive->upload(upload());
    $this->drive->trash($file);
    $this->drive->trash($a);

    $this->drive->restore($file);

    expect($file->folder_id)->toBeNull()->and($file->name)->toBe('note (1).txt');
});

it('refuses to use trashed items', function () {
    $a = $this->drive->createFolder('a');
    $file = $this->drive->upload(upload());
    $this->drive->trash($a);
    $this->drive->trash($file);

    expect(fn () => $this->drive->upload(upload(), $a))->toThrow(InvalidDestination::class)
        ->and(fn () => $this->drive->download($file))->toThrow(DriveException::class)
        ->and(fn () => $this->drive->rename($file, 'x'))->toThrow(DriveException::class)
        ->and(storedCount())->toBe(1);
});

it('permanently deletes a tree and its stored files', function () {
    $a = $this->drive->createFolder('a');
    $b = $this->drive->createFolder('b', $a);
    $this->drive->upload(upload(), $b);
    $kept = $this->drive->upload(upload());

    $this->drive->delete($a);

    expect(Folder::withTrashed()->count())->toBe(0)
        ->and(File::withTrashed()->pluck('id')->all())->toBe([$kept->id])
        ->and(storedCount())->toBe(1);
});

it('keeps stored files when a surrounding transaction rolls back', function () {
    $file = $this->drive->upload(upload());

    DB::beginTransaction();
    $this->drive->delete($file);
    DB::rollBack();

    expect(File::count())->toBe(1)->and(storedCount())->toBe(1);
});

it('empties only the trash of its owner', function () {
    $other = newUser()->drive();
    $other->trash($other->upload(upload()));
    $a = $this->drive->createFolder('a');
    $inside = $this->drive->upload(upload(), $a);
    $this->drive->trash($inside);
    $this->drive->trash($a);
    $this->drive->upload(upload('active.txt'));

    $this->drive->emptyTrash();

    expect($this->drive->trashed())->toHaveCount(0)
        ->and($this->drive->files())->toHaveCount(1)
        ->and($other->trashed())->toHaveCount(1)
        ->and(storedCount())->toBe(2);
});

it('refuses every operation on items of another owner', function (Closure $action) {
    $other = newUser()->drive();
    $folder = $other->createFolder('privé');
    $file = $other->upload(upload(), $folder);

    expect(fn () => $action($this->drive, $file, $folder))->toThrow(NotOwned::class)
        ->and($other->files($folder))->toHaveCount(1)
        ->and(storedCount())->toBe(1);
})->with([
    'folders' => [fn ($d, $file, $folder) => $d->folders($folder)],
    'files' => [fn ($d, $file, $folder) => $d->files($folder)],
    'createFolder' => [fn ($d, $file, $folder) => $d->createFolder('x', $folder)],
    'upload' => [fn ($d, $file, $folder) => $d->upload(upload(), $folder)],
    'download' => [fn ($d, $file, $folder) => $d->download($file)],
    'rename' => [fn ($d, $file, $folder) => $d->rename($file, 'x')],
    'move' => [fn ($d, $file, $folder) => $d->move($file, null)],
    'trash' => [fn ($d, $file, $folder) => $d->trash($folder)],
    'restore' => [fn ($d, $file, $folder) => $d->restore($file)],
    'delete' => [fn ($d, $file, $folder) => $d->delete($folder)],
]);
