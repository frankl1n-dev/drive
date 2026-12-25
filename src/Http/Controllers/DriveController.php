<?php

namespace Frankl1nDev\Drive\Http\Controllers;

use Closure;
use Frankl1nDev\Drive\Exceptions\DriveException;
use Frankl1nDev\Drive\Models\Folder;
use Frankl1nDev\Drive\Models\Item;
use Frankl1nDev\Drive\Models\Share;
use Frankl1nDev\Drive\OwnerDrive;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DriveController
{
    public function index(Request $request, ?int $folder = null): View
    {
        $drive = $this->drive($request);
        $current = $folder === null ? null : $this->active($drive->findFolder($folder));

        return view('drive::index', [
            'folder' => $current,
            'ancestors' => $current?->ancestors() ?? [],
            'folders' => $drive->folders($current),
            'files' => $drive->files($current),
        ]);
    }

    public function createFolder(Request $request): RedirectResponse
    {
        $request->validate(['name' => 'required|string', 'folder_id' => 'nullable|integer'], [
            'name.required' => 'Donnez un nom au dossier.',
        ]);

        return $this->attempt('Dossier créé.', fn () => $this->drive($request)
            ->createFolder($request->input('name'), $this->folderInput($request)));
    }

    public function upload(Request $request): RedirectResponse
    {
        $max = config('drive.max_upload_size');
        $request->validate([
            'files' => 'required|array',
            'files.*' => 'file|max:'.$max,
            'folder_id' => 'nullable|integer',
        ], [
            'files.required' => 'Choisissez au moins un fichier.',
            'files.*.max' => "Un fichier dépasse la taille maximale ({$max} Ko).",
            'files.*.uploaded' => "Un fichier n'a pas pu être envoyé. Il est peut-être trop volumineux pour le serveur.",
        ]);

        return $this->attempt('Envoi terminé.', function () use ($request) {
            $drive = $this->drive($request);
            $folder = $this->folderInput($request);

            foreach ($request->file('files') as $file) {
                $drive->upload($file, $folder);
            }
        });
    }

    public function download(Request $request, int $id): StreamedResponse
    {
        $drive = $this->drive($request);

        return $drive->download($this->active($drive->findFile($id)));
    }

    public function edit(Request $request, string $type, int $id): View
    {
        $drive = $this->drive($request);
        $item = $this->active($this->find($drive, $type, $id));

        return view('drive::edit', [
            'item' => $item,
            'type' => $type,
            'paths' => $drive->folderPaths($item instanceof Folder ? $item : null),
            'shares' => $drive->shares($item),
        ]);
    }

    public function rename(Request $request, string $type, int $id): RedirectResponse
    {
        $request->validate(['name' => 'required|string'], ['name.required' => 'Le nom ne peut pas être vide.']);
        $drive = $this->drive($request);

        return $this->attempt('Nom modifié.', fn () => $drive
            ->rename($this->find($drive, $type, $id), $request->input('name')));
    }

    public function move(Request $request, string $type, int $id): RedirectResponse
    {
        $request->validate(['folder_id' => 'nullable|integer']);
        $drive = $this->drive($request);

        return $this->attempt('Élément déplacé.', fn () => $drive
            ->move($this->find($drive, $type, $id), $this->folderInput($request)));
    }

    public function share(Request $request, string $type, int $id): RedirectResponse
    {
        $request->validate([
            'expires_at' => 'nullable|date_format:Y-m-d|after_or_equal:today',
            // bcrypt ignore ce qui dépasse 72 octets.
            'password' => ['nullable', 'string', 'min:6', function (string $attribute, string $value, Closure $fail) {
                if (strlen($value) > 72) {
                    $fail('Le mot de passe est trop long.');
                }
            }],
        ], [
            'expires_at.*' => "La date d'expiration n'est pas valide ou est déjà passée.",
            'password.min' => 'Le mot de passe doit contenir au moins 6 caractères.',
        ]);
        $drive = $this->drive($request);
        $date = $request->input('expires_at');

        return $this->attempt('Lien créé.', fn () => $drive->share(
            $this->find($drive, $type, $id),
            $date ? Carbon::parse($date)->endOfDay() : null,
            $request->input('password'),
        ));
    }

    public function unshare(Request $request, int $share): RedirectResponse
    {
        $model = Share::query()->findOrFail($share);
        // Le lien d'un autre utilisateur se comporte comme un lien inexistant.
        $this->find($this->drive($request), $model->folder_id !== null ? 'folders' : 'files', $model->item()->id);

        return $this->attempt('Lien supprimé.', fn () => $this->drive($request)->unshare($model));
    }

    public function trash(Request $request, string $type, int $id): RedirectResponse
    {
        $drive = $this->drive($request);

        return $this->attempt('Élément placé dans la corbeille.', fn () => $drive->trash($this->find($drive, $type, $id)));
    }

    public function trashed(Request $request): View
    {
        return view('drive::trash', ['items' => $this->drive($request)->trashed()]);
    }

    public function restore(Request $request, string $type, int $id): RedirectResponse
    {
        $drive = $this->drive($request);

        return $this->attempt('Élément restauré.', fn () => $drive->restore($this->find($drive, $type, $id)));
    }

    public function delete(Request $request, string $type, int $id): RedirectResponse
    {
        $drive = $this->drive($request);
        $item = $this->find($drive, $type, $id);
        abort_unless($item->trashed(), 404);

        return $this->attempt('Élément supprimé définitivement.', fn () => $drive->delete($item));
    }

    public function emptyTrash(Request $request): RedirectResponse
    {
        return $this->attempt('Corbeille vidée.', fn () => $this->drive($request)->emptyTrash());
    }

    private function drive(Request $request): OwnerDrive
    {
        $user = $request->user();
        abort_unless($user instanceof Model, 403);

        return new OwnerDrive($user);
    }

    private function find(OwnerDrive $drive, string $type, int $id): Item
    {
        return $type === 'folders' ? $drive->findFolder($id) : $drive->findFile($id);
    }

    private function folderInput(Request $request): ?Folder
    {
        return $request->filled('folder_id') ? $this->drive($request)->findFolder($request->integer('folder_id')) : null;
    }

    /**
     * @template T of Item
     *
     * @param  T  $item
     * @return T
     */
    private function active(Item $item): Item
    {
        abort_if($item->trashed(), 404);

        return $item;
    }

    private function attempt(string $status, Closure $action): RedirectResponse
    {
        try {
            $action();
        } catch (DriveException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('drive_status', $status);
    }
}
