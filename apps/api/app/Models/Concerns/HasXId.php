<?php

namespace App\Models\Concerns;

use App\Support\HashId;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Exposes an opaque Hashids identifier (`x_id`) and resolves either x_id or integer id.
 */
trait HasXId
{
    public function initializeHasXId(): void
    {
        if (! in_array('x_id', $this->appends, true)) {
            $this->appends[] = 'x_id';
        }
    }

    public function getXIdAttribute(): ?string
    {
        return isset($this->attributes['id']) ? HashId::encode((int) $this->attributes['id']) : null;
    }

    public static function resolveIdOrFail(string|int $identifier): static
    {
        $id = HashId::decode($identifier);

        if (! $id) {
            throw (new ModelNotFoundException())->setModel(static::class, [$identifier]);
        }

        return static::findOrFail($id);
    }
}
