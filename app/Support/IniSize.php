<?php

namespace App\Support;

/**
 * Parses PHP ini size shorthand into bytes.
 *
 * Settings such as upload_max_filesize and memory_limit accept values like
 * "20M". Keeping the conversion in one place prevents the upload limit, the
 * profile image optimiser and the background remover from disagreeing about
 * the runtime's actual ceiling.
 */
final class IniSize
{
    public static function bytes(string|false|null $value): ?int
    {
        if ($value === false) {
            return null;
        }

        $value = strtoupper(trim($value));

        if ($value === '' || $value === '0' || $value === '-1') {
            return null;
        }

        $number = (float) $value;
        $bytes = match (substr($value, -1)) {
            'K' => $number * 1024,
            'M' => $number * 1024 * 1024,
            'G' => $number * 1024 * 1024 * 1024,
            default => $number,
        };

        if ($bytes <= 0) {
            return null;
        }

        return (int) floor($bytes);
    }
}
