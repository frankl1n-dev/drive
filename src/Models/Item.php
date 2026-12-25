<?php

namespace Frankl1nDev\Drive\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Élément du drive. Passez par OwnerDrive pour le modifier : appeler delete()
 * directement ne traite ni le contenu d'un dossier ni les fichiers stockés.
 *
 * @property int $id
 * @property string $owner_type
 * @property int|string $owner_id
 * @property int|null $folder_id
 * @property string $name
 * @property string|null $trash_batch
 * @property bool $trash_root
 * @property Carbon|null $deleted_at
 */
abstract class Item extends Model
{
    use SoftDeletes;

    protected $casts = [
        'trash_root' => 'boolean',
    ];

    /** @return MorphTo<Model, $this> */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<Folder, $this> */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class, 'folder_id');
    }

    /**
     * Dossiers parents, du plus haut au plus proche.
     *
     * @return list<Folder>
     */
    public function ancestors(): array
    {
        $ancestors = [];

        for ($folder = $this->folder()->first(); $folder !== null; $folder = $folder->folder()->first()) {
            array_unshift($ancestors, $folder);
        }

        return $ancestors;
    }
}
