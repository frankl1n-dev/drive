<?php

use Frankl1nDev\Drive\Models\File;
use Frankl1nDev\Drive\Models\Folder;
use Frankl1nDev\Drive\Models\Share;

beforeEach(function () {
    $this->user = newUser();
    $this->drive = $this->user->drive();
    $this->actingAs($this->user);
});

it('requires a signed in user', function () {
    auth()->logout();
    $this->get('/drive')->assertRedirect('/login');
    $this->post('/drive/files', ['files' => [upload()]])->assertRedirect('/login');
    expect(File::count())->toBe(0);
});

it('creates a folder, uploads into it and downloads', function () {
    $this->post('/drive/folders', ['name' => 'Docs'])->assertSessionHasNoErrors();
    $folder = Folder::firstOrFail();
    $this->post('/drive/files', ['files' => [upload('a.txt'), upload('b.txt')], 'folder_id' => $folder->id])->assertSessionHasNoErrors();

    $this->get('/drive')->assertOk()->assertSee('Docs')->assertDontSee('a.txt');
    $this->get("/drive/folders/{$folder->id}")->assertOk()->assertSee('a.txt')->assertSee('b.txt');
    $this->get('/drive/files/'.File::firstOrFail()->id.'/download')->assertOk()->assertDownload('a.txt');
});

it('refuses missing and oversized files', function () {
    config()->set('drive.max_upload_size', 1);

    $this->post('/drive/files', [])->assertSessionHasErrors('files');
    $this->post('/drive/files', ['files' => [upload('gros.txt', str_repeat('a', 2000))]])->assertSessionHasErrors('files.0');
    expect(storedCount())->toBe(0);
});

it('escapes names', function () {
    $file = $this->drive->upload(upload(), name: '<script>alert(1)<script>');
    $url = $this->drive->share($file)->url();
    $this->get("/drive/files/{$file->id}/edit")->assertDontSee('<script>alert', false);
    $this->get('/drive')->assertDontSee('<script>alert', false);
    $this->get($url)->assertDontSee('<script>alert', false);
    $this->drive->trash($file);
    $this->get('/drive/trash')->assertSee('<script>alert')->assertDontSee('<script>alert', false);
});

it('renames and moves, reporting refusals', function () {
    $a = $this->drive->createFolder('a');
    $b = $this->drive->createFolder('b', $a);

    $this->get("/drive/folders/{$a->id}/edit")->assertOk()->assertDontSee('a / b');
    $this->get("/drive/folders/{$b->id}/edit")->assertOk()->assertSee('value="'.$a->id.'" selected', false);

    $this->patch("/drive/folders/{$a->id}/parent", ['folder_id' => $b->id])->assertSessionHasErrors();
    $this->patch("/drive/folders/{$b->id}/parent", ['folder_id' => ''])->assertSessionHasNoErrors();
    $this->patch("/drive/folders/{$b->id}/name", ['name' => 'a'])->assertSessionHasErrors();
    $this->patch("/drive/folders/{$b->id}/name", ['name' => 'c'])->assertSessionHasNoErrors();
    expect($b->fresh()->only('name', 'folder_id'))->toBe(['name' => 'c', 'folder_id' => null]);
});

it('manages the trash', function () {
    $folder = $this->drive->createFolder('Docs');
    $url = "/drive/trash/folders/{$folder->id}";

    $this->delete($url)->assertNotFound();
    $this->delete("/drive/folders/{$folder->id}")->assertSessionHasNoErrors();
    $this->get("/drive/folders/{$folder->id}")->assertNotFound();
    $this->get('/drive/trash')->assertOk()->assertSee('Docs');
    $this->patch($url)->assertSessionHasNoErrors();
    $this->get('/drive')->assertSee('Docs');

    $this->delete("/drive/folders/{$folder->id}");
    $this->delete($url)->assertSessionHasNoErrors();
    $this->drive->trash($this->drive->upload(upload()));
    $this->delete('/drive/trash')->assertSessionHasNoErrors();
    expect(Folder::withTrashed()->count() + File::withTrashed()->count() + storedCount())->toBe(0);
});

it('creates and removes links', function () {
    $folder = $this->drive->createFolder('Docs');
    $url = "/drive/folders/{$folder->id}";

    $this->post("{$url}/shares", ['expires_at' => now()->subDay()->toDateString()])->assertSessionHasErrors('expires_at');
    $this->post("{$url}/shares", ['password' => 'court'])->assertSessionHasErrors('password');
    $this->post("{$url}/shares", ['expires_at' => now()->toDateString(), 'password' => 'ouvre-toi'])->assertSessionHasNoErrors();

    $share = Share::firstOrFail();
    expect($share->isAvailable())->toBeTrue()->and($share->checkPassword('ouvre-toi'))->toBeTrue();
    $this->get("{$url}/edit")->assertOk()->assertSee($share->url());

    $this->delete("/drive/shares/{$share->id}")->assertSessionHasNoErrors();
    expect(Share::count())->toBe(0);
});

it('hides everything that belongs to another user', function (string $method, string $path, array $data = []) {
    $other = newUser()->drive();
    $folder = $other->createFolder('privé');
    $file = $other->upload(upload(), $folder);
    $share = $other->share($file);
    $path = strtr($path, ['{folder}' => $folder->id, '{file}' => $file->id, '{share}' => $share->id]);
    $data = array_map(fn ($value) => $value === '{folder}' ? $folder->id : $value, $data);

    $this->call($method, "/drive/{$path}", $data)->assertNotFound();
    expect($other->files($folder))->toHaveCount(1)->and($other->shares($file))->toHaveCount(1)->and(Folder::count())->toBe(1);
})->with([
    ['GET', 'folders/{folder}'],
    ['GET', 'files/{file}/download'],
    ['GET', 'files/{file}/edit'],
    ['PATCH', 'files/{file}/name', ['name' => 'x']],
    ['PATCH', 'files/{file}/parent'],
    ['DELETE', 'folders/{folder}'],
    ['PATCH', 'trash/files/{file}'],
    ['DELETE', 'trash/files/{file}'],
    ['POST', 'files/{file}/shares'],
    ['DELETE', 'shares/{share}'],
    ['POST', 'folders', ['name' => 'x', 'folder_id' => '{folder}']],
]);

it('searches the whole drive, only in the names of the user', function () {
    newUser()->drive()->upload(upload('rapport étranger.pdf'));
    $docs = $this->drive->createFolder('Rapports');
    $this->drive->upload(upload('Rapport_2026.PDF'), $docs);
    $this->drive->upload(upload('Rapport 100%.txt'));
    $this->drive->upload(upload('autre.txt'));
    $this->drive->trash($this->drive->upload(upload('rapport jeté.txt')));

    $this->get('/drive?q=rapport')->assertOk()->assertSee('Rapports')->assertSee('Rapport_2026.PDF')->assertSee('Rapport 100%.txt')
        ->assertDontSee('autre.txt')->assertDontSee('étranger')->assertDontSee('jeté');
    $this->get('/drive?q=t_2')->assertSee('Rapport_2026.PDF')->assertDontSee('Rapport 100%.txt');
    $this->get('/drive?q=0%25')->assertSee('Rapport 100%.txt')->assertDontSee('Rapport_2026.PDF');
    $this->get('/drive?q=!')->assertSee('Aucun résultat');
    $this->get('/drive?q=rapport&type=pdf')->assertSee('Rapport_2026.PDF')->assertDontSee('Rapport 100%.txt');
});

it('filters by type and ignores unknown filters', function () {
    foreach (['a.docx', 'b.csv', 'c.pdf', 'd.JPG', 'e.zip'] as $name) {
        $this->drive->upload(upload($name));
    }

    foreach (['documents' => 'a.docx', 'spreadsheets' => 'b.csv', 'pdf' => 'c.pdf', 'images' => 'd.JPG'] as $type => $name) {
        expect($this->get("/drive?type={$type}")->assertOk()->viewData('files')->pluck('name')->all())->toBe([$name]);
    }
    $this->get('/drive?type=inconnu')->assertOk()->assertSee('e.zip');
    $this->get('/drive?type[]=pdf&q[]=x')->assertOk()->assertSee('e.zip');
});

it('paginates files and shows folders on the first page only', function () {
    $this->drive->createFolder('Docs');
    foreach (range(10, 31) as $i) {
        $this->drive->upload(upload("f{$i}.txt"));
    }

    expect($this->get('/drive')->assertSee('f29.txt')->assertDontSee('f30.txt')->viewData('folders'))->toHaveCount(1);
    expect($this->get('/drive?page=2')->assertSee('f30.txt')->assertDontSee('f29.txt')->viewData('folders'))->toHaveCount(0);
});
