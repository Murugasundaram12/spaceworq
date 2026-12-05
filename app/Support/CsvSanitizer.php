<?php

namespace App\Support;

class CsvSanitizer
{
    /**
     * Neutralize spreadsheet formula-leading characters (including with leading
     * whitespace or ASCII control characters) so CSV cells open as text literals.
     */
    public static function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            $str = (string) $value;

            return str_starts_with($str, '-') ? "'" . $str : $str;
        }

        $str = str_replace("\0", '', (string) $value);
        if ($str === '') {
            return '';
        }

        if (
            preg_match('/^[\x00-\x20\x7F\x{00A0}\s]*(?:=|\+|-|@)/u', $str) === 1
            || preg_match('/^[\t\r\n\x00-\x1F\x7F]/', $str) === 1
        ) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * @param  array<int, mixed>  $row
     * @return array<int, string>
     */
    public static function sanitizeRow(array $row): array
    {
        return array_map(static fn (mixed $cell): string => self::sanitizeCell($cell), $row);
    }
}
