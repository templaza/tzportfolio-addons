<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: https://tzportfolio.com

# Technical Support:  https://github.com/templaza/tzportfolio-addons/issues

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Reads the uploaded CSV file, some rows at a time.
 */
class CsvHelper
{
    private const PREFIX = 'tz_import_export_';

    /**
     * The path of an uploaded file. The key is random and belongs to the session of the user.
     */
    public static function path(string $key): string
    {
        $app = Factory::getApplication();

        if (!preg_match('/^[0-9a-f]{32}$/D', $key) || $app->getUserState('tz_import_export.key') !== $key) {
            throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_FILE_GONE'));
        }

        $path = $app->get('tmp_path') . '/' . self::PREFIX . $key . '.csv';

        if (!is_file($path)) {
            throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_FILE_GONE'));
        }

        return $path;
    }

    /**
     * Keeps an uploaded file as UTF-8 for the next requests.
     *
     * @return  string  The key of the file
     */
    public static function keep(array $upload): string
    {
        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'] ?? '')) {
            throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_UPLOAD'));
        }

        $text = (string) file_get_contents($upload['tmp_name']);

        if (str_starts_with($text, "\xEF\xBB\xBF")) {
            $text = substr($text, 3);
        } elseif (str_starts_with($text, "\xFF\xFE") || str_starts_with($text, "\xFE\xFF")) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-16');
            $text = str_starts_with($text, "\xEF\xBB\xBF") ? substr($text, 3) : $text;
        } elseif (!mb_check_encoding($text, 'UTF-8')) {
            // Excel for Windows
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }

        if (trim($text) === '' || str_contains($text, "\0")) {
            throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_NOT_CSV'));
        }

        $app = Factory::getApplication();
        self::clean();

        $key = bin2hex(random_bytes(16));

        if (file_put_contents($app->get('tmp_path') . '/' . self::PREFIX . $key . '.csv', $text) === false) {
            throw new \RuntimeException(Text::_('PLG_MIGRATION_IMPORT_EXPORT_ERROR_TMP'));
        }

        $app->setUserState('tz_import_export.key', $key);

        return $key;
    }

    /**
     * Removes the file of this session.
     */
    public static function clean(): void
    {
        $app = Factory::getApplication();
        $key = (string) $app->getUserState('tz_import_export.key');

        if (preg_match('/^[0-9a-f]{32}$/D', $key)) {
            @unlink($app->get('tmp_path') . '/' . self::PREFIX . $key . '.csv');
        }

        $app->setUserState('tz_import_export.key', null);
    }

    /**
     * Reads rows.
     *
     * @param   string   $path   The file
     * @param   integer  $start  The first row, 0 is the row after the names of the columns
     * @param   integer  $limit  The most rows to keep, 0 only counts
     *
     * @return  array  columns (names as written), rows (row number => column in lower case => text), total
     */
    public static function read(string $path, int $start = 0, int $limit = 0): array
    {
        $file = fopen($path, 'r');
        $line = (string) fgets($file);
        rewind($file);

        // Excel uses a semicolon in many countries
        $counts    = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        $delimiter = array_search(max($counts), $counts, true);
        $columns   = array_map(static fn($name) => trim((string) $name), fgetcsv($file, null, $delimiter, '"', '') ?: []);
        $keys      = array_map('mb_strtolower', $columns);
        $rows      = [];
        $total     = 0;

        while (($cells = fgetcsv($file, null, $delimiter, '"', '')) !== false) {
            if (trim(implode('', $cells)) === '') {
                continue;
            }

            if ($total >= $start && $total < $start + $limit) {
                $row = [];

                foreach ($keys as $i => $key) {
                    if ($key !== '') {
                        $cell = (string) ($cells[$i] ?? '');
                        // The export puts an apostrophe before a text that a spreadsheet would run as a formula
                        $row[$key] = preg_match("/^'\s*[=+\-@]/", $cell) ? substr($cell, 1) : $cell;
                    }
                }

                $rows[$total + 1] = $row;
            }

            $total++;
        }

        fclose($file);

        return ['columns' => $columns, 'rows' => $rows, 'total' => $total];
    }
}
