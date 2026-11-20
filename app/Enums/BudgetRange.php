<?php

namespace App\Enums;

/**
 * Historical budget bands retained for displaying existing submissions.
 *
 * Values are stable identifiers stored by earlier form versions; labels are
 * built at render time so the configured currency can still be respected.
 *
 * Note: the "intl" PHP extension is not required here. Laravel's Number helper
 * would need it, so amounts are formatted with plain PHP instead.
 */
enum BudgetRange: string
{
    case Under1000 = 'under-1000';
    case From1000To5000 = '1000-5000';
    case From5000To15000 = '5000-15000';
    case Over15000 = 'over-15000';
    case NotSure = 'not-sure';

    public function label(): string
    {
        $currency = (string) config('portfolio.contact.currency');

        return match ($this) {
            self::Under1000 => 'Under '.self::amount(1000, $currency),
            self::From1000To5000 => self::amount(1000, $currency).' – '.self::amount(5000, $currency),
            self::From5000To15000 => self::amount(5000, $currency).' – '.self::amount(15000, $currency),
            self::Over15000 => 'Over '.self::amount(15000, $currency),
            self::NotSure => 'Not sure yet',
        };
    }

    /**
     * Allowed values, used to keep configuration and validation in sync.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Value/label pairs for a select element.
     *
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

    /**
     * Format a stored budget value for display.
     *
     * Historical submissions store the enum identifiers above, while custom
     * ranges are stored as normalised visitor text. Known identifiers keep
     * their friendly configured labels; everything else is shown as entered.
     */
    public static function labelFor(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return self::tryFrom($value)?->label() ?? $value;
    }

    private static function amount(int $amount, string $currency): string
    {
        return $currency.number_format($amount);
    }
}
