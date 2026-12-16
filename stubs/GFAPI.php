<?php

declare(strict_types=1);

/**
 * Minimal stand-in for Gravity Forms' API class.
 */
final class GFAPI
{
    /** @var array<int, array<string, mixed>> */
    public static array $forms = [];

    /** @var array<int, array<string, mixed>> */
    public static array $inactiveForms = [];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function get_forms(bool $isActive = true, bool $isTrash = false, string $sortColumn = 'id'): array
    {
        return array_values(self::$forms);
    }

    /**
     * @return array<string, mixed>|false
     */
    public static function get_form(int $formId): array|false
    {
        return self::$forms[$formId] ?? self::$inactiveForms[$formId] ?? false;
    }
}
