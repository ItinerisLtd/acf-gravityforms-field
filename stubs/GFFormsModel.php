<?php

declare(strict_types=1);

/**
 * Minimal stand-in for Gravity Forms' form model class.
 */
final class GFFormsModel
{
    public static int $columnsQueries = 0;

    /**
     * @param array<int, string> $columns
     *
     * @return array<int, mixed>
     */
    public static function get_forms_columns(
        ?bool $active = true,
        ?bool $trash = false,
        string $sortColumn = 'id',
        string $sortDir = 'ASC',
        array $columns = ['id'],
    ): array {
        self::$columnsQueries++;

        return array_values(GFAPI::$forms);
    }
}
