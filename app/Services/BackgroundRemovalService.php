<?php

namespace App\Services;

use GdImage;
use Illuminate\Support\Facades\Log;
use SplFixedArray;
use Throwable;

/**
 * Removes a photographic background and returns a genuinely transparent
 * cutout, using only PHP and GD.
 *
 * This is a conservative local segmentation engine, not a CSS trick. It
 * samples the border colours of a portrait, estimates the dominant studio /
 * wall / sky palette, flood-fills the connected background from the top and
 * sides, refines the mask through hair gaps, and finally applies a one-pixel
 * alpha matte along the subject edge so hair and clothing do not look cut
 * with scissors.
 *
 * It is deliberately allowed to give up. Screenshots, UI mockups, banners,
 * very wide images and busy backgrounds are not suitable for this treatment:
 * returning null lets the caller keep the original opaque image, which is
 * always better than removing meaningful content.
 */
class BackgroundRemovalService
{
    /**
     * Below this size there is not enough detail to segment safely.
     */
    private const MIN_DIMENSION = 96;

    /**
     * Segmentation runs on a smaller copy to keep memory and CPU bounded.
     */
    private const MAX_SEGMENTATION_DIMENSION = 1200;

    /**
     * The cutout is upscaled to this longest edge, never beyond the source.
     */
    private const MAX_OUTPUT_DIMENSION = 1600;

    /**
     * Profile pictures are square or portrait. A very wide image is almost
     * always a screenshot, website preview or banner whose UI is meaningful.
     */
    private const MAX_SUBJECT_ASPECT_RATIO = 1.35;

    private const MIN_BACKGROUND_COVERAGE = 0.04;

    private const MAX_BACKGROUND_COVERAGE = 0.94;

    private const MIN_DOMINANT_SHARE = 0.55;

    private const MAX_BORDER_SPREAD = 50.0;

    private const PALETTE_SIZE = 6;

    private const PALETTE_MERGE_DISTANCE = 42.0;

    private const MIN_BORDER_MATCH = 0.85;

    private const MASK_REFINEMENT_PASSES = 2;

    private const MEMORY_HEADROOM_BYTES = 24 * 1024 * 1024;

    /**
     * Return a transparent cutout of the supplied image, or null when the
     * image is unsuitable or processing fails.
     *
     * The caller always owns the returned image and must destroy it.
     */
    public function removeFromImage(GdImage $source): ?GdImage
    {
        try {
            $width = imagesx($source);
            $height = imagesy($source);

            if ($width < self::MIN_DIMENSION || $height < self::MIN_DIMENSION) {
                return null;
            }

            if ($width > $height * self::MAX_SUBJECT_ASPECT_RATIO) {
                return null;
            }

            if (! $this->hasMemoryFor($width, $height)) {
                return null;
            }

            if (! imageistruecolor($source)) {
                if (! imagepalettetotruecolor($source)) {
                    return null;
                }
            }

            // An image that already has transparency is already a cutout.
            // Preserve its alpha instead of trying to segment it again.
            if ($this->hasTransparency($source)) {
                return $this->copyImage($source);
            }

            $working = $this->downscale($source, self::MAX_SEGMENTATION_DIMENSION);

            if ($working === null) {
                return null;
            }

            try {
                $model = $this->estimateBackground($working);

                if ($model === null) {
                    return null;
                }

                $mask = $this->floodBackground($working, $model['palette'], $model['tolerance']);

                if ($mask === null) {
                    return null;
                }

                $coverage = $this->coverage($mask);

                if ($coverage < self::MIN_BACKGROUND_COVERAGE || $coverage > self::MAX_BACKGROUND_COVERAGE) {
                    return null;
                }

                $cutout = $this->applyMask($working, $mask, $model['palette'], $model['tolerance']);

                if ($cutout === null) {
                    return null;
                }
            } finally {
                imagedestroy($working);
            }

            $currentMax = max(imagesx($cutout), imagesy($cutout));
            $targetMax = min(self::MAX_OUTPUT_DIMENSION, max($width, $height));

            if ($targetMax > $currentMax) {
                $resized = $this->scaleTo($cutout, $targetMax);

                if ($resized === null) {
                    imagedestroy($cutout);

                    return null;
                }

                if ($resized !== $cutout) {
                    imagedestroy($cutout);
                }

                $cutout = $resized;
            }

            return $cutout;
        } catch (Throwable $exception) {
            Log::warning('Profile background removal failed; keeping the original background.', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Detect a transparent background in an already-processed image.
     */
    private function hasTransparency(GdImage $image): bool
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $trueColor = imageistruecolor($image);

        for ($row = 0; $row <= 9; $row++) {
            for ($column = 0; $column <= 9; $column++) {
                $x = min($width - 1, (int) round($width * $column / 9));
                $y = min($height - 1, (int) round($height * $row / 9));
                $color = imagecolorat($image, $x, $y);

                if ($trueColor) {
                    if ((($color >> 24) & 0x7F) > 0) {
                        return true;
                    }

                    continue;
                }

                $rgba = imagecolorsforindex($image, $color);

                if ((int) ($rgba['alpha'] ?? 0) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    private function copyImage(GdImage $source): ?GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $copy = imagecreatetruecolor($width, $height);

        if ($copy === false) {
            return null;
        }

        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        $transparent = imagecolorallocatealpha($copy, 0, 0, 0, 127);
        imagefilledrectangle($copy, 0, 0, $width - 1, $height - 1, $transparent);

        if (! imagecopy($copy, $source, 0, 0, 0, 0, $width, $height)) {
            imagedestroy($copy);

            return null;
        }

        return $copy;
    }

    private function downscale(GdImage $source, int $maxDimension): ?GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1.0, $maxDimension / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $working = imagecreatetruecolor($newWidth, $newHeight);

        if ($working === false) {
            return null;
        }

        imagealphablending($working, false);
        imagesavealpha($working, true);
        $transparent = imagecolorallocatealpha($working, 0, 0, 0, 127);
        imagefilledrectangle($working, 0, 0, $newWidth - 1, $newHeight - 1, $transparent);

        if (! imagecopyresampled($working, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
            imagedestroy($working);

            return null;
        }

        return $working;
    }

    /**
     * Estimate the background palette from the top and side borders.
     *
     * The bottom border is deliberately ignored: that is where clothing and
     * shoulders usually touch the frame, and treating a shirt as background
     * would cut the subject in half.
     *
     * @return array{palette: list<array{0: int, 1: int, 2: int}>, tolerance: float}|null
     */
    private function estimateBackground(GdImage $image): ?array
    {
        $samples = $this->sampleBorderColors($image);

        if (count($samples) < 100) {
            return null;
        }

        $sampleCount = count($samples);
        $k = min(self::PALETTE_SIZE, $sampleCount);

        usort($samples, static function (array $a, array $b): int {
            return ($a[0] + $a[1] + $a[2]) <=> ($b[0] + $b[1] + $b[2]);
        });

        $centroids = [];

        for ($index = 0; $index < $k; $index++) {
            $sampleIndex = (int) floor(($index + 0.5) * $sampleCount / $k);
            $centroids[] = $samples[min($sampleIndex, $sampleCount - 1)];
        }

        for ($iteration = 0; $iteration < 8; $iteration++) {
            $sums = array_fill(0, $k, [0.0, 0.0, 0.0, 0]);

            foreach ($samples as $sample) {
                $best = 0;
                $bestDistance = PHP_FLOAT_MAX;

                foreach ($centroids as $centroidIndex => $centroid) {
                    $distance = $this->distanceSquared($sample, $centroid);

                    if ($distance < $bestDistance) {
                        $bestDistance = $distance;
                        $best = $centroidIndex;
                    }
                }

                $sums[$best][0] += $sample[0];
                $sums[$best][1] += $sample[1];
                $sums[$best][2] += $sample[2];
                $sums[$best][3]++;
            }

            foreach ($centroids as $centroidIndex => $centroid) {
                if ($sums[$centroidIndex][3] > 0) {
                    $centroids[$centroidIndex] = [
                        (int) round($sums[$centroidIndex][0] / $sums[$centroidIndex][3]),
                        (int) round($sums[$centroidIndex][1] / $sums[$centroidIndex][3]),
                        (int) round($sums[$centroidIndex][2] / $sums[$centroidIndex][3]),
                    ];
                }
            }
        }

        $counts = array_fill(0, $k, 0);

        foreach ($samples as $sample) {
            $best = 0;
            $bestDistance = PHP_FLOAT_MAX;

            foreach ($centroids as $centroidIndex => $centroid) {
                $distance = $this->distanceSquared($sample, $centroid);

                if ($distance < $bestDistance) {
                    $bestDistance = $distance;
                    $best = $centroidIndex;
                }
            }

            $counts[$best]++;
        }

        $dominant = array_search(max($counts), $counts, true);

        if ($dominant === false || ($counts[$dominant] / $sampleCount) < self::MIN_DOMINANT_SHARE) {
            return null;
        }

        $dominantColor = $centroids[$dominant];
        $palette = [];

        foreach ($centroids as $centroidIndex => $centroid) {
            if ($counts[$centroidIndex] === 0) {
                continue;
            }

            if ($this->distance($centroid, $dominantColor) <= self::PALETTE_MERGE_DISTANCE) {
                $palette[] = $centroid;
            }
        }

        if ($palette === []) {
            return null;
        }

        $distances = [];

        foreach ($samples as $sample) {
            $bestDistance = PHP_FLOAT_MAX;

            foreach ($palette as $color) {
                $bestDistance = min($bestDistance, $this->distanceSquared($sample, $color));
            }

            $distances[] = sqrt($bestDistance);
        }

        sort($distances);
        $p85 = $distances[(int) floor(0.85 * ($sampleCount - 1))];

        if ($p85 > self::MAX_BORDER_SPREAD) {
            return null;
        }

        $within = 0;

        foreach ($distances as $distance) {
            if ($distance <= 60.0) {
                $within++;
            }
        }

        if (($within / $sampleCount) < self::MIN_BORDER_MATCH) {
            return null;
        }

        return [
            'palette' => $palette,
            'tolerance' => max(22.0, min(46.0, 18.0 + $p85)),
        ];
    }

    /**
     * @return list<array{0: int, 1: int, 2: int}>
     */
    private function sampleBorderColors(GdImage $image): array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $band = max(3, min(16, (int) round(min($width, $height) * 0.015)));
        $stepX = max(1, (int) floor($width / 60));
        $stepY = max(1, (int) floor($height / 80));
        $samples = [];

        for ($y = 0; $y < $band; $y++) {
            for ($x = 0; $x < $width; $x += $stepX) {
                $color = imagecolorat($image, $x, $y);
                $samples[] = [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF];
            }
        }

        $limit = (int) floor($height * 0.85);

        for ($x = 0; $x < $band; $x++) {
            for ($y = 0; $y < $limit; $y += $stepY) {
                foreach ([$x, $width - 1 - $x] as $sampleX) {
                    $color = imagecolorat($image, $sampleX, $y);
                    $samples[] = [($color >> 16) & 0xFF, ($color >> 8) & 0xFF, $color & 0xFF];
                }
            }
        }

        return $samples;
    }

    /**
     * Flood-fill the connected background from the top and sides.
     */
    private function floodBackground(GdImage $image, array $palette, float $tolerance): ?string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $size = $width * $height;
        $matches = str_repeat("\0", $size);
        $toleranceSquared = $tolerance * $tolerance;

        for ($y = 0; $y < $height; $y++) {
            $row = $y * $width;

            for ($x = 0; $x < $width; $x++) {
                $color = imagecolorat($image, $x, $y);
                $r = ($color >> 16) & 0xFF;
                $g = ($color >> 8) & 0xFF;
                $b = $color & 0xFF;

                if ($this->matchesPalette($r, $g, $b, $palette, $toleranceSquared)) {
                    $matches[$row + $x] = "\1";
                }
            }
        }

        $mask = str_repeat("\0", $size);
        $queue = new SplFixedArray($size);
        $head = 0;
        $tail = 0;

        $seed = static function (int $index) use (&$mask, &$queue, &$tail, $matches): void {
            if ($matches[$index] !== "\1" || $mask[$index] !== "\0") {
                return;
            }

            $mask[$index] = "\1";
            $queue[$tail++] = $index;
        };

        for ($x = 0; $x < $width; $x++) {
            $seed($x);
        }

        $limit = (int) floor($height * 0.85);

        for ($y = 1; $y < $limit; $y++) {
            $seed($y * $width);
            $seed(($y * $width) + $width - 1);
        }

        while ($head < $tail) {
            $index = $queue[$head++];

            if ($index >= $width) {
                $neighbor = $index - $width;

                if ($matches[$neighbor] === "\1" && $mask[$neighbor] === "\0") {
                    $mask[$neighbor] = "\1";
                    $queue[$tail++] = $neighbor;
                }
            }

            if ($index < $size - $width) {
                $neighbor = $index + $width;

                if ($matches[$neighbor] === "\1" && $mask[$neighbor] === "\0") {
                    $mask[$neighbor] = "\1";
                    $queue[$tail++] = $neighbor;
                }
            }

            $column = $index % $width;

            if ($column > 0) {
                $neighbor = $index - 1;

                if ($matches[$neighbor] === "\1" && $mask[$neighbor] === "\0") {
                    $mask[$neighbor] = "\1";
                    $queue[$tail++] = $neighbor;
                }
            }

            if ($column < $width - 1) {
                $neighbor = $index + 1;

                if ($matches[$neighbor] === "\1" && $mask[$neighbor] === "\0") {
                    $mask[$neighbor] = "\1";
                    $queue[$tail++] = $neighbor;
                }
            }
        }

        $this->refineMask($mask, $matches, $width, $height);

        return $mask;
    }

    /**
     * Close thin background-coloured gaps between hair strands and around the
     * silhouette. Only pixels that already match the background palette can
     * be added, so the subject itself is never eroded.
     */
    private function refineMask(string &$mask, string $matches, int $width, int $height): void
    {
        for ($pass = 0; $pass < self::MASK_REFINEMENT_PASSES; $pass++) {
            $changes = [];

            for ($y = 1; $y < $height - 1; $y++) {
                $row = $y * $width;

                for ($x = 1; $x < $width - 1; $x++) {
                    $index = $row + $x;

                    if ($mask[$index] === "\1" || $matches[$index] !== "\1") {
                        continue;
                    }

                    $backgroundNeighbors = 0;

                    if ($mask[$index - 1] === "\1") {
                        $backgroundNeighbors++;
                    }

                    if ($mask[$index + 1] === "\1") {
                        $backgroundNeighbors++;
                    }

                    if ($mask[$index - $width] === "\1") {
                        $backgroundNeighbors++;
                    }

                    if ($mask[$index + $width] === "\1") {
                        $backgroundNeighbors++;
                    }

                    if ($backgroundNeighbors >= 3) {
                        $changes[] = $index;
                    }
                }
            }

            if ($changes === []) {
                break;
            }

            foreach ($changes as $index) {
                $mask[$index] = "\1";
            }
        }
    }

    private function coverage(string $mask): float
    {
        $length = strlen($mask);

        return $length === 0 ? 0.0 : substr_count($mask, "\1") / $length;
    }

    private function applyMask(GdImage $source, string $mask, array $palette, float $tolerance): ?GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $output = imagecreatetruecolor($width, $height);

        if ($output === false) {
            return null;
        }

        imagealphablending($output, false);
        imagesavealpha($output, true);

        if (! imagecopy($output, $source, 0, 0, 0, 0, $width, $height)) {
            imagedestroy($output);

            return null;
        }

        $transparent = 0x7F000000;
        $low = max(6.0, $tolerance * 0.45);
        $high = max(36.0, $tolerance * 1.7);

        for ($y = 0; $y < $height; $y++) {
            $row = $y * $width;

            for ($x = 0; $x < $width; $x++) {
                $index = $row + $x;
                $isBackground = $mask[$index] === "\1";
                $isEdge = false;

                if ($x > 0 && $mask[$index - 1] !== $mask[$index]) {
                    $isEdge = true;
                } elseif ($x < $width - 1 && $mask[$index + 1] !== $mask[$index]) {
                    $isEdge = true;
                } elseif ($y > 0 && $mask[$index - $width] !== $mask[$index]) {
                    $isEdge = true;
                } elseif ($y < $height - 1 && $mask[$index + $width] !== $mask[$index]) {
                    $isEdge = true;
                }

                if (! $isBackground && ! $isEdge) {
                    continue;
                }

                if ($isBackground && ! $isEdge) {
                    imagesetpixel($output, $x, $y, $transparent);

                    continue;
                }

                $color = imagecolorat($source, $x, $y);
                $r = ($color >> 16) & 0xFF;
                $g = ($color >> 8) & 0xFF;
                $b = $color & 0xFF;
                $nearest = $this->nearestPaletteColor($r, $g, $b, $palette);
                $distance = sqrt(
                    (($r - $nearest[0]) ** 2) + (($g - $nearest[1]) ** 2) + (($b - $nearest[2]) ** 2)
                );
                $alpha = ($distance - $low) / max(1.0, $high - $low);
                $alpha = max(0.0, min(1.0, $alpha));

                if ($alpha <= 0.06) {
                    imagesetpixel($output, $x, $y, $transparent);

                    continue;
                }

                if ($alpha >= 0.94) {
                    imagesetpixel($output, $x, $y, $color & 0xFFFFFF);

                    continue;
                }

                // Undo the background contribution in the semi-transparent
                // edge pixel so hair does not carry a white fringe.
                $foregroundR = ($r - ((1.0 - $alpha) * $nearest[0])) / $alpha;
                $foregroundG = ($g - ((1.0 - $alpha) * $nearest[1])) / $alpha;
                $foregroundB = ($b - ((1.0 - $alpha) * $nearest[2])) / $alpha;
                $foregroundR = max(0, min(255, (int) round($foregroundR)));
                $foregroundG = max(0, min(255, (int) round($foregroundG)));
                $foregroundB = max(0, min(255, (int) round($foregroundB)));
                $gdAlpha = 127 - (int) round($alpha * 127);
                $packed = ($gdAlpha << 24) | ($foregroundR << 16) | ($foregroundG << 8) | $foregroundB;
                imagesetpixel($output, $x, $y, $packed);
            }
        }

        return $output;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function nearestPaletteColor(int $r, int $g, int $b, array $palette): array
    {
        $nearest = $palette[0];
        $nearestDistance = PHP_FLOAT_MAX;

        foreach ($palette as $color) {
            $distance = (($r - $color[0]) ** 2) + (($g - $color[1]) ** 2) + (($b - $color[2]) ** 2);

            if ($distance < $nearestDistance) {
                $nearestDistance = $distance;
                $nearest = $color;
            }
        }

        return $nearest;
    }

    private function scaleTo(GdImage $image, int $targetMax): ?GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = $targetMax / max($width, $height);

        if (abs($scale - 1.0) < 0.001) {
            return $image;
        }

        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $resized = imagecreatetruecolor($newWidth, $newHeight);

        if ($resized === false) {
            return null;
        }

        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefilledrectangle($resized, 0, 0, $newWidth - 1, $newHeight - 1, $transparent);

        if (! imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height)) {
            imagedestroy($resized);

            return null;
        }

        return $resized;
    }

    private function matchesPalette(int $r, int $g, int $b, array $palette, float $toleranceSquared): bool
    {
        foreach ($palette as $color) {
            $dr = $r - $color[0];
            $dg = $g - $color[1];
            $db = $b - $color[2];

            if (($dr * $dr) + ($dg * $dg) + ($db * $db) <= $toleranceSquared) {
                return true;
            }
        }

        return false;
    }

    private function distanceSquared(array $a, array $b): float
    {
        $dr = $a[0] - $b[0];
        $dg = $a[1] - $b[1];
        $db = $a[2] - $b[2];

        return ($dr * $dr) + ($dg * $dg) + ($db * $db);
    }

    private function distance(array $a, array $b): float
    {
        return sqrt($this->distanceSquared($a, $b));
    }

    private function hasMemoryFor(int $width, int $height): bool
    {
        $limit = $this->iniBytes((string) ini_get('memory_limit'));

        if ($limit === null) {
            return true;
        }

        $estimated = ($width * $height * 4) * 2 + self::MEMORY_HEADROOM_BYTES;

        return (memory_get_usage(true) + $estimated) < $limit;
    }

    private function iniBytes(string $value): ?int
    {
        $value = strtoupper(trim($value));

        if ($value === '' || $value === '0' || $value === '-1') {
            return null;
        }

        $number = (float) $value;
        $unit = substr($value, -1);
        $bytes = match ($unit) {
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
