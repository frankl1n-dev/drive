<?php

namespace Frankl1nDev\Drive\Http\Controllers;

use Frankl1nDev\Drive\Models\File;
use Frankl1nDev\Drive\Models\Folder;
use Frankl1nDev\Drive\Models\Share;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShareController
{
    public function show(Request $request, string $token, ?int $folder = null): View|RedirectResponse
    {
        $share = $this->share($token);

        if ($this->isLocked($request, $share)) {
            return $folder === null
                ? view('drive::share.password', ['share' => $share])
                : redirect()->route('drive.share.show', $token);
        }

        $item = $folder === null ? $share->item() : Folder::query()->findOrFail($folder);
        abort_unless($share->covers($item), 404);

        if ($item instanceof File) {
            return view('drive::share.show', ['share' => $share, 'item' => $item, 'ancestors' => [], 'folders' => [], 'files' => [$item]]);
        }

        return view('drive::share.show', [
            'share' => $share,
            'item' => $item,
            // Les parents du dossier partagé ne sont pas révélés.
            'ancestors' => array_filter($item->ancestors(), fn (Folder $parent) => $share->covers($parent)),
            'folders' => Folder::query()->where('folder_id', $item->id)->orderBy('name')->get(),
            'files' => File::query()->where('folder_id', $item->id)->orderBy('name')->get(),
        ]);
    }

    public function unlock(Request $request, string $token): RedirectResponse
    {
        $share = $this->share($token);
        $password = $request->input('password');

        if (! is_string($password) || ! $share->checkPassword($password)) {
            return redirect()->route('drive.share.show', $token)->withErrors('Mot de passe incorrect.');
        }

        $request->session()->put($this->sessionKey($share), true);

        return redirect()->route('drive.share.show', $token);
    }

    public function download(Request $request, string $token, int $file): StreamedResponse|RedirectResponse
    {
        $share = $this->share($token);

        if ($this->isLocked($request, $share)) {
            return redirect()->route('drive.share.show', $token);
        }

        $model = File::query()->findOrFail($file);
        abort_unless($share->covers($model), 404);

        return $model->toDownload();
    }

    private function share(string $token): Share
    {
        $share = Share::query()->where('token', $token)->first();
        abort_unless($share !== null && $share->isAvailable(), 404);

        return $share;
    }

    private function isLocked(Request $request, Share $share): bool
    {
        return $share->password !== null && ! $request->session()->has($this->sessionKey($share));
    }

    private function sessionKey(Share $share): string
    {
        return 'drive_share_'.$share->id;
    }
}
