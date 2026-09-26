<?php
namespace App\Traits;
use Illuminate\Support\Str;

trait EnumHelpers
{
    /**
     * Get array of all enum values.
     */
    public static function values(): array
    {
        /** @disregard P1005 */
        return array_column(self::cases(), 'value');
    }

    /**
     * Get array of all enum names/keys.
     */
    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }

    /**
     * Convert Enum to an associative array [Value => Name/Label].
     * Useful for dropdown select options.
     */
    public static function toArray(): array
    {
        return array_column(self::cases(), 'value', 'name');
    }

    /**
     * Convert Enum to select options array [{label: '...', value: '...'}]
     * Useful for Vue / React / Inertia frontends.
     */
    public static function toSelectOptions(): array
    {
        return array_map(fn($case) => [
            'label' => (
                method_exists($case, 'label') 
                ? str_replace("_", " ", Str::title($case->label())) : str_replace("_", " ", Str::title($case->name))
            ),    
            'value' => $case->value,
        ], self::cases());
    }

    /**
     * Get a random Enum case value.
     */
    public static function random(): self
    {
        $cases = self::cases();
        return $cases[array_rand($cases)];
    }

    /**
     * Check if a given value exists in the Enum.
     */
    public static function isValid(mixed $value): bool
    {
        return in_array($value, self::values(), true);
    }
}