<?php

namespace App\Support;

use Hashids\Hashids;

/**
 * Encodes and decodes integer primary keys into opaque public identifiers (xId).
 */
class HashId
{
    private static ?Hashids $instance = null;

    private static function client(): Hashids
    {
        if (self::$instance === null) {
            $salt = (string) config('app.hashid_salt', env('HASHID_SALT', 'riskexchange-portfolio-salt'));
            self::$instance = new Hashids($salt, 6);
        }

        return self::$instance;
    }

    public static function encode(?int $id): ?string
    {
        if ($id === null || $id <= 0) {
            return null;
        }

        return self::client()->encode($id);
    }

    public static function decode(string|int|null $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || ctype_digit((string) $value)) {
            return (int) $value;
        }

        $decoded = self::client()->decode((string) $value);

        return $decoded[0] ?? null;
    }
}
