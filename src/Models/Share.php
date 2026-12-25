<?php

namespace Frankl1nDev\Drive\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Lien public vers un fichier ou un dossier.
 *
 * @property int $id
 * @property int|null $folder_id
 * @property int|null $file_id
 * @property string $token
 * @property string|null $password
 * @property Carbon|null $expires_at
 */
class Share extends Model
{
    protected $table = 'drive_shares';

    protected $hidden = ['token', 'password'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    /** @return BelongsTo<Folder, $this> */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class)->withTrashed();
    }

    /** @return BelongsTo<File, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class)->withTrashed();
    }

    /**
     * Élément partagé, même s'il est dans la corbeille.
     */
    public function item(): Item
    {
        return $this->folder_id !== null ? $this->folder()->firstOrFail() : $this->file()->firstOrFail();
    }

    public function hasExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Le lien ne donne accès à rien s'il a expiré ou si l'élément est dans la corbeille.
     */
    public function isAvailable(): bool
    {
        return ! $this->hasExpired() && ! $this->item()->trashed();
    }

    public function checkPassword(string $password): bool
    {
        return $this->password === null || Hash::check($password, $this->password);
    }

    /**
     * Indique si l'élément est celui du lien, ou se trouve dans le dossier partagé.
     */
    public function covers(Item $item): bool
    {
        if ($item->trashed()) {
            return false;
        }

        if ($this->folder_id === null) {
            return $item instanceof File && $item->id === $this->file_id;
        }

        return ($item instanceof Folder && $item->id === $this->folder_id)
            || in_array($this->folder_id, array_column($item->ancestors(), 'id'), true);
    }

    /**
     * Adresse publique. Nécessite Drive::shareRoutes().
     */
    public function url(): string
    {
        return route('drive.share.show', $this->token);
    }
}
