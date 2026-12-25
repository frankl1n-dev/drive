<?php

use Frankl1nDev\Drive\Exceptions\DriveException;
use Frankl1nDev\Drive\Models\Share;

beforeEach(function () {
    $this->drive = newUser()->drive();
    $this->top = $this->drive->createFolder('Dossier secret');
    $this->shared = $this->drive->createFolder('Partagé', $this->top);
    $this->sub = $this->drive->createFolder('Sous-dossier', $this->shared);
    $this->inside = $this->drive->upload(upload('dedans.txt', 'contenu dedans'), $this->sub);
    $this->outside = $this->drive->upload(upload('dehors.txt'), $this->top);
});

it('shares a file without an account', function () {
    $share = $this->drive->share($this->inside);

    $this->get($share->url())->assertOk()->assertSee('dedans.txt')->assertDontSee('Sous-dossier');
    $response = $this->get($share->url().'/files/'.$this->inside->id)->assertOk()->assertDownload('dedans.txt');
    expect($response->streamedContent())->toBe('contenu dedans');
});

it('shares a folder with its content, hiding its parents', function () {
    $url = $this->drive->share($this->shared)->url();

    $this->get($url)->assertOk()->assertSee('Sous-dossier')->assertDontSee('Dossier secret');
    $this->get("{$url}/folders/{$this->sub->id}")->assertOk()
        ->assertSee('dedans.txt')->assertSee('Partagé')->assertDontSee('Dossier secret');
    $this->get("{$url}/files/{$this->inside->id}")->assertOk();
});

it('gives no access outside of the shared item', function () {
    $folderUrl = $this->drive->share($this->shared)->url();
    $fileUrl = $this->drive->share($this->inside)->url();

    $this->get("{$folderUrl}/files/{$this->outside->id}")->assertNotFound();
    $this->get("{$folderUrl}/folders/{$this->top->id}")->assertNotFound();
    $this->get("{$fileUrl}/files/{$this->outside->id}")->assertNotFound();
    $this->get("{$fileUrl}/folders/{$this->sub->id}")->assertNotFound();
});

it('does not confuse a shared file with a folder having the same id', function () {
    expect($this->top->id)->toBe($this->inside->id);
    $url = $this->drive->share($this->inside)->url();

    $this->get("{$url}/folders/{$this->top->id}")->assertNotFound();
});

it('stops covering items moved out of the shared folder', function () {
    $url = $this->drive->share($this->shared)->url();
    $this->drive->move($this->inside, $this->top);

    $this->get("{$url}/files/{$this->inside->id}")->assertNotFound();
});

it('closes the link while the item is in the trash', function () {
    $url = $this->drive->share($this->shared)->url();

    $this->drive->trash($this->inside);
    $this->get("{$url}/files/{$this->inside->id}")->assertNotFound();

    $this->drive->trash($this->top);
    $this->get($url)->assertNotFound();
    $this->get("{$url}/folders/{$this->sub->id}")->assertNotFound();

    $this->drive->restore($this->top);
    $this->get($url)->assertOk();
});

it('closes expired and removed links', function () {
    $share = $this->drive->share($this->shared, now()->addHour());
    $this->get($share->url())->assertOk();
    $this->travel(2)->hours();
    $this->get($share->url())->assertNotFound();
    $this->get("{$share->url()}/files/{$this->inside->id}")->assertNotFound();
    $this->travelBack();

    $this->drive->unshare($share);
    $this->get($share->url())->assertNotFound();
});

it('asks for the password before giving access', function () {
    $share = $this->drive->share($this->shared, password: 'ouvre-toi');
    $other = $this->drive->share($this->top, password: 'autre-secret');
    $url = $share->url();

    expect($share->password)->not->toContain('ouvre-toi')
        ->and($share->toArray())->not->toHaveKeys(['password', 'token']);
    $this->get($url)->assertOk()->assertDontSee('Partagé')->assertDontSee('Sous-dossier');
    $this->get("{$url}/files/{$this->inside->id}")->assertRedirect($url);
    $this->get("{$url}/folders/{$this->sub->id}")->assertRedirect($url);

    $this->post($url, ['password' => 'faux'])->assertSessionHasErrors();
    $this->post($url, ['password' => ['ouvre-toi']])->assertSessionHasErrors();
    $this->get("{$url}/files/{$this->inside->id}")->assertRedirect($url);

    $this->post($url, ['password' => 'ouvre-toi'])->assertRedirect($url);
    $this->get($url)->assertSee('Sous-dossier');
    $this->get("{$url}/files/{$this->inside->id}")->assertOk();
    $this->get("{$other->url()}/files/{$this->outside->id}")->assertRedirect($other->url());
});

it('limits password attempts', function () {
    $url = $this->drive->share($this->shared, password: 'ouvre-toi')->url();

    foreach (range(1, 10) as $try) {
        $this->post($url, ['password' => 'faux'])->assertRedirect();
    }
    $this->post($url, ['password' => 'ouvre-toi'])->assertTooManyRequests();
});

it('deletes the links with the item', function () {
    $this->drive->share($this->inside);
    $this->drive->share($this->shared);
    $this->drive->delete($this->top);

    expect(Share::count())->toBe(0);
});

it('refuses invalid shares', function () {
    expect(fn () => $this->drive->share($this->shared, now()->subMinute()))->toThrow(DriveException::class)
        ->and(fn () => $this->drive->share($this->shared, password: ''))->toThrow(DriveException::class);
    $this->drive->trash($this->shared);
    expect(fn () => $this->drive->share($this->shared))->toThrow(DriveException::class);
});
