<?php

namespace App\Support;

/**
 * Small textarea-to-array helpers shared by the CMS content controllers.
 *
 * Editors type plain text rather than JSON. Each helper trims blank lines and
 * preserves every non-empty line in the order the editor used, including
 * repeated lines that an editor may have entered deliberately.
 */
final class ContentLists
{
    /**
     * @return list<string>
     */
    public static function lines(?string $value): array
    {
        return array_values(
            collect(preg_split('/\r?\n/', (string) $value))
                ->map(fn (?string $line): string => trim((string) $line))
                ->filter()
                ->values()
                ->all()
        );
    }

    /**
     * Parse "Label | Value" lines into an ordered list of pairs.
     *
     * @return list<array{label: string, value: string}>
     */
    public static function pairs(?string $value): array
    {
        return collect(self::lines($value))
            ->map(function (string $line): ?array {
                [$label, $text] = array_pad(explode('|', $line, 2), 2, '');
                $label = trim($label);
                $text = trim($text);

                return $label === '' || $text === ''
                    ? null
                    : ['label' => $label, 'value' => $text];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Parse "Title | Description" lines into principle rows.
     *
     * @return list<array{title: string, text: string}>
     */
    public static function principles(?string $value): array
    {
        return collect(self::lines($value))
            ->map(function (string $line): ?array {
                [$title, $text] = array_pad(explode('|', $line, 2), 2, '');
                $title = trim($title);
                $text = trim($text);

                return $title === '' || $text === ''
                    ? null
                    : ['title' => $title, 'text' => $text];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Parse "Value | Label | Suffix" lines into the homepage stat rows.
     *
     * @return list<array{value: string, label: string, suffix: string}>
     */
    public static function stats(?string $value): array
    {
        return collect(self::lines($value))
            ->map(function (string $line): ?array {
                [$number, $label, $suffix] = array_pad(explode('|', $line, 3), 3, '');
                $number = trim($number);
                $label = trim($label);
                $suffix = trim($suffix);

                return $number === '' || $label === ''
                    ? null
                    : ['value' => $number, 'label' => $label, 'suffix' => $suffix];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $lines
     */
    public static function linesText(array $lines): string
    {
        return collect($lines)
            ->map(fn ($line): string => trim((string) $line))
            ->filter()
            ->implode("\n");
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    public static function pairsText(array $rows): string
    {
        return collect($rows)
            ->map(fn (array $row): string => trim(($row['label'] ?? '').' | '.($row['value'] ?? ''), ' |'))
            ->filter()
            ->implode("\n");
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    public static function principlesText(array $rows): string
    {
        return collect($rows)
            ->map(fn (array $row): string => trim(($row['title'] ?? '').' | '.($row['text'] ?? ''), ' |'))
            ->filter()
            ->implode("\n");
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    public static function statsText(array $rows): string
    {
        return collect($rows)
            ->map(fn (array $row): string => trim(
                ($row['value'] ?? '').' | '.($row['label'] ?? '').' | '.($row['suffix'] ?? ''),
                ' |'
            ))
            ->filter()
            ->implode("\n");
    }
}
