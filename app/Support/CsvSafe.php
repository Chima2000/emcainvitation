<?php

namespace App\Support;

/**
 * Guards spreadsheet formula injection when writing CSV exports.
 */
class CsvSafe
{
    public static function cell(mixed $value): string
    {
        $string = trim((string) $value);

        if ($string === '') {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $string) === 1) {
            return "'".$string;
        }

        return $string;
    }
}
