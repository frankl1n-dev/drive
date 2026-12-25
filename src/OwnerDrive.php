<?php

namespace Frankl1nDev\Drive;

use Closure;
use DateTimeInterface;
use Frankl1nDev\Drive\Exceptions\DriveException;
use Frankl1nDev\Drive\Exceptions\InvalidDestination;
use Frankl1nDev\Drive\Exceptions\InvalidName;
use Frankl1nDev\Drive\Exceptions\NameAlreadyTaken;
use Frankl1nDev\Drive\Exceptions\NotOwned;
use Frankl1nDev\Drive\Models\File;
use Frankl1nDev\Drive\Models\Folder;
use Frankl1nDev\Drive\Models\Item;
use Frankl1nDev\Drive\Models\Share;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class OwnerDrive
{
    private const MAX_NAME_LENGTH = 255;

    public function __construct(private readonly Model $owner)
    {
        if (! $owner->exists) {
            throw new DriveException('Le propriétaire doit être enregistré en base.');
        }
    }

    /**
     * Sous-dossiers d'un dossier, ou de la racine.
     *
     * @return Collection<int, Folder>
     */
    public function folders(?Folder $in = null): Collection
    {
        return $this->owned(Folder::class)->where('folder_id', $this->destinationId($in))->orderBy('name')->get();
    }

    /**
     * Fichiers d'un dossier, ou de la racine.
     *
     * @return Collection<int, File>
     */
    public function files(?Folder $in = null): Collection
    {
        return $this->owned(File::class)->where('folder_id', $this->destinationId($in))->orderBy('name')->get();
    }

    /**
     * Fichiers page par page : ceux d'un dossier ou, avec une recherche, ceux
     * de tout le drive.
     *
     * @param  key-of<File::TYPES>|null  $type
     * @return LengthAwarePaginator<int, File>
     */
    public function paginateFiles(?Folder $in = null, ?string $search = null, ?string $type = null, int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->owned(File::class);

        if ($search === null) {
            $query->where('folder_id', $this->destinationId($in));
        } else {
            $this->whereNameLike($query, '%'.$this->escapeLike($search).'%');
        }

        if ($type !== null) {
            $query->where(function (Builder $query) use ($type) {
                foreach (File::TYPES[$type] as $extension) {
                    $this->whereNameLike($query, '%.'.$extension, 'or');
                }
            });
        }

        return $query->orderBy('name')->orderBy('id')->paginate($perPage);
    }

    /**
     * Dossiers de tout le drive dont le nom contient le texte cherché.
     *
     * @return Collection<int, Folder>
     */
    public function searchFolders(string $search, int $limit = 20): Collection
    {
        $query = $this->owned(Folder::class);
        $this->whereNameLike($query, '%'.$this->escapeLike($search).'%');

        return $query->orderBy('name')->limit($limit)->get();
    }

    /**
     * Dossier du propriétaire, corbeille comprise.
     */
    public function findFolder(int $id): Folder
    {
        return $this->owned(Folder::class)->withTrashed()->findOrFail($id);
    }

    /**
     * Fichier du propriétaire, corbeille comprise.
     */
    public function findFile(int $id): File
    {
        return $this->owned(File::class)->withTrashed()->findOrFail($id);
    }

    /**
     * Chemin de chaque dossier, par identifiant : [3 => 'Documents / 2026'].
     *
     * @param  Folder|null  $except  Dossier à ignorer avec ses sous-dossiers.
     * @return array<int, string>
     */
    public function folderPaths(?Folder $except = null): array
    {
        $children = $this->owned(Folder::class)->orderBy('name')->get()->groupBy(fn (Folder $folder) => (int) $folder->folder_id);
        $paths = [];

        $walk = function (int $parentId, string $prefix) use (&$walk, &$paths, $children, $except): void {
            foreach ($children->get($parentId, []) as $folder) {
                if ($folder->id !== $except?->id) {
                    $paths[$folder->id] = $prefix.$folder->name;
                    $walk($folder->id, $paths[$folder->id].' / ');
                }
            }
        };
        $walk(0, '');

        return $paths;
    }

    /**
     * Crée un lien public vers un fichier, ou vers un dossier et son contenu.
     */
    public function share(Item $item, ?DateTimeInterface $expiresAt = null, ?string $password = null): Share
    {
        if ($expiresAt !== null && $expiresAt <= now()) {
            throw new DriveException("La date d'expiration est déjà passée.");
        }

        if ($password === '') {
            throw new DriveException('Le mot de passe ne peut pas être vide.');
        }

        return $this->transaction(function () use ($item, $expiresAt, $password) {
            $this->syncActive($item);

            $share = new Share;
            $share->forceFill([
                $item instanceof Folder ? 'folder_id' : 'file_id' => $item->id,
                'token' => Str::random(40),
                'password' => $password === null ? null : Hash::make($password),
                'expires_at' => $expiresAt,
            ])->save();

            return $share;
        });
    }

    /**
     * Liens d'un élément, y compris ceux qui ont expiré.
     *
     * @return Collection<int, Share>
     */
    public function shares(Item $item): Collection
    {
        $this->sync($item);

        return Share::query()->where($item instanceof Folder ? 'folder_id' : 'file_id', $item->id)->latest('id')->get();
    }

    public function unshare(Share $share): void
    {
        $this->sync($share->item());
        $share->delete();
    }

    public function createFolder(string $name, ?Folder $in = null): Folder
    {
        $name = $this->validName($name);

        return $this->transaction(function () use ($name, $in) {
            $folderId = $this->destinationId($in);
            $this->ensureNameIsFree(Folder::class, $folderId, $name);

            return $this->create(new Folder, ['folder_id' => $folderId, 'name' => $name]);
        });
    }

    /**
     * Enregistre un fichier envoyé. Si le nom est déjà pris, un numéro est
     * ajouté : « photo (1).jpg ».
     */
    public function upload(UploadedFile $upload, ?Folder $in = null, ?string $name = null): File
    {
        if (! $upload->isValid()) {
            throw new DriveException($upload->getErrorMessage());
        }

        $name = $this->validName($name ?? $upload->getClientOriginalName());
        $this->destinationId($in);

        $disk = (string) config('drive.disk');
        // Le nom fourni par le client n'est jamais utilisé dans le chemin.
        $path = Storage::disk($disk)->putFileAs((string) config('drive.prefix'), $upload, (string) Str::uuid());

        if ($path === false) {
            throw new DriveException("Impossible d'écrire le fichier sur le disque [{$disk}].");
        }

        try {
            return $this->transaction(function () use ($upload, $in, $name, $disk, $path) {
                $folderId = $this->destinationId($in);

                return $this->create(new File, [
                    'folder_id' => $folderId,
                    'name' => $this->availableName(File::class, $folderId, $name),
                    'disk' => $disk,
                    'path' => $path,
                    'mime_type' => $upload->getMimeType(),
                    'size' => (int) $upload->getSize(),
                ]);
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }
    }

    public function download(File $file): StreamedResponse
    {
        $this->sync($file);

        if ($file->trashed()) {
            throw new DriveException('Ce fichier est dans la corbeille.');
        }

        return $file->toDownload();
    }

    /**
     * @template T of Item
     *
     * @param  T  $item
     * @return T
     */
    public function rename(Item $item, string $name): Item
    {
        $name = $this->validName($name);

        return $this->transaction(function () use ($item, $name) {
            $this->syncActive($item);
            $this->ensureNameIsFree($item::class, $item->folder_id, $name, $item->id);
            $item->forceFill(['name' => $name])->save();

            return $item;
        });
    }

    /**
     * Déplace un élément vers un dossier, ou vers la racine avec null.
     *
     * @template T of Item
     *
     * @param  T  $item
     * @return T
     */
    public function move(Item $item, ?Folder $to): Item
    {
        return $this->transaction(function () use ($item, $to) {
            $this->syncActive($item);
            $folderId = $this->destinationId($to);

            if ($item instanceof Folder && $folderId !== null
                && in_array($folderId, array_merge(...$this->levels($item)), true)) {
                throw new InvalidDestination('Un dossier ne peut pas être déplacé dans lui-même.');
            }

            $this->ensureNameIsFree($item::class, $folderId, $item->name, $item->id);
            $item->forceFill(['folder_id' => $folderId])->save();

            return $item;
        });
    }

    /**
     * Met un élément à la corbeille, avec tout son contenu si c'est un dossier.
     */
    public function trash(Item $item): void
    {
        $this->transaction(function () use ($item) {
            $this->sync($item);

            if ($item->trashed()) {
                return;
            }

            // Le lot permet de restaurer uniquement ce qui a été supprimé ensemble.
            $values = ['deleted_at' => now(), 'trash_batch' => (string) Str::uuid()];

            if ($item instanceof Folder) {
                $ids = array_merge(...$this->levels($item, fn (Builder $query) => $query->whereNull('deleted_at')));
                File::query()->whereIntegerInRaw('folder_id', $ids)->update($values);
                Folder::query()->whereIntegerInRaw('id', $ids)->update($values);
            }

            $item->forceFill([...$values, 'trash_root' => true])->save();
        });
    }

    /**
     * Éléments mis à la corbeille, sans détailler le contenu des dossiers.
     *
     * @return BaseCollection<int, Item>
     */
    public function trashed(): BaseCollection
    {
        return collect([Folder::class, File::class])->flatMap(
            fn (string $class) => $this->owned($class)->onlyTrashed()->where('trash_root', true)->orderBy('name')->get()->all()
        );
    }

    /**
     * Restaure un élément. Il revient à la racine si son dossier n'est plus
     * disponible, et reçoit un numéro si son nom a été repris.
     *
     * @template T of Item
     *
     * @param  T  $item
     * @return T
     */
    public function restore(Item $item): Item
    {
        return $this->transaction(function () use ($item) {
            $this->sync($item);

            if (! $item->trashed()) {
                return $item;
            }

            $values = ['deleted_at' => null, 'trash_batch' => null, 'trash_root' => false];
            $batch = $item->trash_batch;

            if ($item instanceof Folder && $batch !== null) {
                $ids = array_merge(...$this->levels($item, fn (Builder $query) => $query->where('trash_batch', $batch)));
                File::withTrashed()->whereIntegerInRaw('folder_id', $ids)->where('trash_batch', $batch)->update($values);
                Folder::withTrashed()->whereIntegerInRaw('id', $ids)->update($values);
            }

            $folderId = Folder::query()->whereKey($item->folder_id)->exists() ? $item->folder_id : null;

            $item->forceFill([
                ...$values,
                'folder_id' => $folderId,
                'name' => $this->availableName($item::class, $folderId, $item->name, $item->id),
            ])->save();

            return $item;
        });
    }

    /**
     * Supprime définitivement un élément et tout ce qu'il contient, y compris
     * le contenu déjà placé à la corbeille.
     */
    public function delete(Item $item): void
    {
        $this->transaction(function () use ($item) {
            $this->sync($item);

            if ($item instanceof Folder) {
                $levels = $this->levels($item);
                $files = File::withTrashed()->whereIntegerInRaw('folder_id', array_merge(...$levels));
            } else {
                $levels = [];
                $files = File::withTrashed()->whereKey($item->id);
            }

            $stored = $files->clone()->toBase()->get(['disk', 'path']);
            $files->forceDelete();

            // Du plus profond vers la racine, à cause des clés étrangères.
            foreach (array_reverse($levels) as $ids) {
                Folder::withTrashed()->whereIntegerInRaw('id', $ids)->forceDelete();
            }

            // Une annulation en base ne doit pas faire perdre les fichiers.
            $item->getConnection()->afterCommit(function () use ($stored) {
                foreach ($stored->groupBy('disk') as $disk => $files) {
                    Storage::disk((string) $disk)->delete($files->pluck('path')->all());
                }
            });
        });
    }

    public function emptyTrash(): void
    {
        // La suppression d'un dossier peut emporter d'autres éléments de la liste.
        while ($item = $this->trashed()->first()) {
            $this->delete($item);
        }
    }

    /**
     * @template T of Item
     *
     * @param  class-string<T>  $class
     * @return Builder<T>
     */
    private function owned(string $class): Builder
    {
        return $class::query()
            ->where('owner_type', $this->owner->getMorphClass())
            ->where('owner_id', $this->owner->getKey());
    }

    /**
     * Comparaison sans tenir compte de la casse, identique sur toutes les bases.
     *
     * @param  Builder<covariant Item>  $query
     */
    private function whereNameLike(Builder $query, string $pattern, string $boolean = 'and'): void
    {
        $query->whereRaw("lower(name) like ? escape '!'", [mb_strtolower($pattern)], $boolean);
    }

    private function escapeLike(string $value): string
    {
        return strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']);
    }

    /**
     * @template T of Item
     *
     * @param  T  $item
     * @param  array<model-property<T>, mixed>  $attributes
     * @return T
     */
    private function create(Item $item, array $attributes): Item
    {
        $item->forceFill([
            'owner_type' => $this->owner->getMorphClass(),
            'owner_id' => $this->owner->getKey(),
            ...$attributes,
        ])->save();

        return $item;
    }

    /**
     * Verrouille le propriétaire, pour que deux requêtes simultanées ne
     * puissent ni prendre le même nom ni créer une boucle de dossiers.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    private function transaction(Closure $callback): mixed
    {
        return (new Folder)->getConnection()->transaction(function () use ($callback) {
            $this->owner->newQueryWithoutScopes()->whereKey($this->owner->getKey())->lockForUpdate()->first();

            return $callback();
        });
    }

    /**
     * Recharge l'élément et vérifie son propriétaire.
     */
    private function sync(Item $item): void
    {
        $item->refresh();

        if ($item->owner_type !== $this->owner->getMorphClass()
            || (string) $item->owner_id !== (string) $this->owner->getKey()) {
            throw new NotOwned("Cet élément n'appartient pas à ce propriétaire.");
        }
    }

    private function syncActive(Item $item): void
    {
        $this->sync($item);

        if ($item->trashed()) {
            throw new DriveException('Cet élément est dans la corbeille.');
        }
    }

    private function destinationId(?Folder $folder): ?int
    {
        if ($folder === null) {
            return null;
        }

        $this->sync($folder);

        if ($folder->trashed()) {
            throw new InvalidDestination('Ce dossier est dans la corbeille.');
        }

        return $folder->id;
    }

    /**
     * Identifiants du dossier et de ses sous-dossiers, niveau par niveau.
     *
     * @param  (Closure(Builder<Folder>): mixed)|null  $constraint
     * @return non-empty-list<list<int>>
     */
    private function levels(Folder $folder, ?Closure $constraint = null): array
    {
        $levels = [[$folder->id]];
        $ids = [$folder->id];

        while (true) {
            $query = Folder::withTrashed()->whereIntegerInRaw('folder_id', $ids);

            if ($constraint) {
                $constraint($query);
            }

            $ids = array_values($query->pluck('id')->map(fn ($id) => (int) $id)->all());

            if ($ids === []) {
                return $levels;
            }

            $levels[] = $ids;
        }
    }

    private function validName(string $name): string
    {
        $name = trim($name);

        if ($name === '' || $name === '.' || $name === '..'
            || ! mb_check_encoding($name, 'UTF-8')
            || mb_strlen($name) > self::MAX_NAME_LENGTH
            || preg_match('#[/\\\\\x00-\x1F\x7F]#', $name)) {
            throw new InvalidName('Nom vide, trop long ou contenant des caractères interdits.');
        }

        return $name;
    }

    /** @param  class-string<Item>  $class */
    private function nameIsTaken(string $class, ?int $folderId, string $name, ?int $exceptId = null): bool
    {
        return $this->owned($class)
            ->where('folder_id', $folderId)
            ->where('name', $name)
            ->when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    /** @param  class-string<Item>  $class */
    private function ensureNameIsFree(string $class, ?int $folderId, string $name, ?int $exceptId = null): void
    {
        if ($this->nameIsTaken($class, $folderId, $name, $exceptId)) {
            throw new NameAlreadyTaken("Le nom « {$name} » est déjà utilisé dans ce dossier.");
        }
    }

    /** @param  class-string<Item>  $class */
    private function availableName(string $class, ?int $folderId, string $name, ?int $exceptId = null): string
    {
        // Au-delà de 20 caractères, ce qui suit le point n'est pas une extension.
        $hasExtension = $class === File::class && preg_match('/^(.+)(\.[^.]{1,20})$/us', $name, $parts);
        [$base, $extension] = $hasExtension ? [$parts[1], $parts[2]] : [$name, ''];
        $candidate = $name;

        for ($i = 1; $this->nameIsTaken($class, $folderId, $candidate, $exceptId); $i++) {
            $suffix = " ({$i}){$extension}";
            $candidate = mb_substr($base, 0, self::MAX_NAME_LENGTH - mb_strlen($suffix)).$suffix;
        }

        return $candidate;
    }
}
