<?php

namespace Frankl1nDev\Drive\Models;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * @property string $disk
 * @property string $path
 * @property string|null $mime_type
 * @property int $size
 */
class File extends Item
{
    /** Extensions reconnues pour chaque type de fichier. */
    public const TYPES = [
        'documents' => ['doc', 'docx', 'odt', 'rtf', 'txt', 'md'],
        'spreadsheets' => ['xls', 'xlsx', 'ods', 'csv'],
        'pdf' => ['pdf'],
        'images' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif', 'heic', 'bmp'],
    ];

    protected $table = 'drive_files';

    protected $hidden = ['disk', 'path'];

    protected $casts = [
        'trash_root' => 'boolean',
        'size' => 'integer',
    ];

    /**
     * Réponse de téléchargement, sans contrôle d'accès : voir OwnerDrive::download().
     */
    public function toDownload(): StreamedResponse
    {
        return Storage::disk($this->disk)->download($this->path, $this->name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function extension(): string
    {
        return mb_strtolower(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    /**
     * Clé de TYPES, ou null si l'extension n'est pas reconnue.
     */
    public function type(): ?string
    {
        foreach (self::TYPES as $type => $extensions) {
            if (in_array($this->extension(), $extensions, true)) {
                return $type;
            }
        }

        return null;
    }

    public function humanSize(): string
    {
        $size = $this->size;

        foreach (['o', 'Ko', 'Mo', 'Go'] as $unit) {
            if ($size < 1024) {
                break;
            }
            $size /= 1024;
        }

        return number_format($size, $unit === 'o' ? 0 : 1, ',', ' ').' '.$unit;
    }
}
