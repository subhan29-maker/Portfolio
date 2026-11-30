<?php

namespace App\Support;

/**
 * The largest upload the application and PHP runtime will both accept.
 *
 * A fixed application limit is not enough: PHP silently drops bodies above
 * post_max_size and rejects files above upload_max_filesize before Laravel can
 * validate them. Resolving the smaller ceiling once keeps validation and the
 * browser-side guard in sync.
 */
final class UploadLimit
{
    /**
     * Room for the rest of the multipart body around a single file.
     */
    private const POST_BODY_HEADROOM_KILOBYTES = 64;

    public function kilobytes(int $applicationMaximum): int
    {
        $limits = [max(1, $applicationMaximum)];
        $uploadLimit = $this->iniKilobytes(ini_get('upload_max_filesize'));
        $postLimit = $this->iniKilobytes(ini_get('post_max_size'));

        if ($uploadLimit !== null) {
            $limits[] = $uploadLimit;
        }

        if ($postLimit !== null) {
            $limits[] = max(1, $postLimit - self::POST_BODY_HEADROOM_KILOBYTES);
        }

        return max(1, min($limits));
    }

    public function label(int $applicationMaximum): string
    {
        $kilobytes = $this->kilobytes($applicationMaximum);

        if ($kilobytes % 1024 !== 0) {
            return $kilobytes.' KB';
        }

        return (int) ($kilobytes / 1024).' MB';
    }

    private function iniKilobytes(string|false $value): ?int
    {
        $bytes = IniSize::bytes($value);

        return $bytes === null ? null : max(1, (int) floor($bytes / 1024));
    }
}
