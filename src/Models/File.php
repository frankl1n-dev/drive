<?php

namespace Frankl1nDev\Drive\Models;

/**
 * @property string $disk
 * @property string $path
 * @property string|null $mime_type
 * @property int $size
 */
class File extends Item
{
    protected $table = 'drive_files';

    protected $hidden = ['disk', 'path'];

    protected $casts = [
        'trash_root' => 'boolean',
        'size' => 'integer',
    ];
}
