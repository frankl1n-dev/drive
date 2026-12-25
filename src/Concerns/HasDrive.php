<?php

namespace Frankl1nDev\Drive\Concerns;

use Frankl1nDev\Drive\OwnerDrive;

/**
 * À utiliser sur un modèle Eloquent.
 *
 * @phpstan-ignore trait.unused
 */
trait HasDrive
{
    public function drive(): OwnerDrive
    {
        return new OwnerDrive($this);
    }
}
