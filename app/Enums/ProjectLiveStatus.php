<?php

namespace App\Enums;

/**
 * How a project's public "Live" state is decided.
 *
 * Automatic follows the saved live URL. Manual choices are saved explicitly and
 * are never overridden by a later URL change.
 */
enum ProjectLiveStatus: string
{
    case Automatic = 'automatic';
    case ManualLive = 'manual_live';
    case ManualNotYet = 'manual_not_yet';

    public function label(): string
    {
        return match ($this) {
            self::Automatic => 'Automatic',
            self::ManualLive => 'Manual — Live',
            self::ManualNotYet => 'Manual — Live Not Yet',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Automatic => 'Follows the Live demo URL.',
            self::ManualLive => 'Always shown as Live, even without a URL.',
            self::ManualNotYet => 'Always shown as Live Not Yet, even with a URL.',
        };
    }

    /**
     * Resolve the public-facing state from the stored mode and saved URL.
     */
    public function isLive(bool $hasLiveUrl): bool
    {
        return match ($this) {
            self::Automatic => $hasLiveUrl,
            self::ManualLive => true,
            self::ManualNotYet => false,
        };
    }

    public function isManual(): bool
    {
        return $this !== self::Automatic;
    }

    public function badgeModifier(): string
    {
        return match ($this) {
            self::Automatic => 'badge--muted',
            self::ManualLive => 'badge--ok',
            self::ManualNotYet => 'badge--warning',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
