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

use Joomla\Database\DatabaseInterface;

/**
 * The columns of the CSV file and the way extra fields are written in it.
 */
class ColumnsHelper
{
    /** Between several values of one cell, for example tags or images */
    public const SEPARATOR = ' | ';

    /** Between a category and its parent */
    public const LEVEL     = ' > ';

    public const COLUMNS   = [
        'id', 'title', 'alias', 'category', 'secondary_categories', 'tags', 'state', 'featured', 'access', 'language',
        'created', 'publish_up', 'publish_down', 'author', 'introtext', 'fulltext', 'type', 'image', 'image_caption',
        'gallery', 'video', 'metadesc', 'metakey', 'field_group',
    ];

    public const STATES    = ['published' => 1, 'unpublished' => 0, 'archived' => 2, 'trashed' => -2];

    /** Field types that keep several texts as JSON, in the order of the cell */
    public const PARTS     = [
        'url'      => ['url', 'text'],
        'image'    => ['image', 'alt'],
        'file'     => ['file', 'text'],
        'location' => ['address', 'lat', 'lng'],
    ];

    /** Field types with choices */
    public const CHOICES   = ['dropdownlist', 'multipleselect', 'radio', 'checkboxes'];

    /**
     * The extra fields by the name of their column: "field:Floor area", or "field:Floor area #12" when
     * two fields have the same title.
     *
     * @return  object[]  id, title, type, value
     */
    public static function fields(DatabaseInterface $db): array
    {
        $query  = $db->getQuery(true)
            ->select($db->quoteName(['id', 'title', 'type', 'value']))
            ->from($db->quoteName('#__tz_portfolio_fields'))
            ->order('ordering, id');
        $fields = [];

        foreach ($db->setQuery($query)->loadObjectList() as $field) {
            $name = 'field:' . trim($field->title);

            if (isset($fields[mb_strtolower($name)])) {
                $name .= ' #' . (int) $field->id;
            }

            $field->column                 = $name;
            $fields[mb_strtolower($name)] = $field;
        }

        return $fields;
    }

    /**
     * The choices of a field: value => text.
     */
    private static function choices(object $field): array
    {
        $choices = [];

        foreach ((array) json_decode((string) $field->value) as $option) {
            if (is_object($option)) {
                $text                                      = trim((string) ($option->text ?? ''));
                $value                                     = (string) ($option->value ?? '');
                $choices[$value !== '' ? $value : $text] = $text !== '' ? $text : $value;
            }
        }

        return $choices;
    }

    /**
     * A stored value as people write it.
     */
    public static function toCell(object $field, string $value): string
    {
        if (isset(self::PARTS[$field->type])) {
            $data = json_decode($value, true);

            if (is_array($data)) {
                $parts = array_map(static fn($key) => trim((string) ($data[$key] ?? '')), self::PARTS[$field->type]);
                // "#joomlaImage…" only repeats the size of the image
                $parts[0] = in_array($field->type, ['image', 'file'], true) ? explode('#', $parts[0], 2)[0] : $parts[0];

                return rtrim(implode(self::SEPARATOR, $parts), ' |');
            }
        }

        if (in_array($field->type, self::CHOICES, true)) {
            $choices = self::choices($field);

            return implode(self::SEPARATOR, array_map(static fn($part) => $choices[$part] ?? $part, explode('|', $value)));
        }

        return $value;
    }

    /**
     * A cell as the field takes it from its form.
     *
     * @return  string|array
     */
    public static function fromCell(object $field, string $cell)
    {
        $cell = trim($cell);

        if ($cell === '') {
            return '';
        }

        if (isset(self::PARTS[$field->type])) {
            $data = json_decode($cell, true);

            if (is_array($data)) {
                return $data;
            }

            $keys  = self::PARTS[$field->type];
            $parts = array_pad(array_map('trim', explode('|', $cell, count($keys))), count($keys), '');

            return array_combine($keys, $parts);
        }

        if (in_array($field->type, self::CHOICES, true)) {
            $byText = array_change_key_case(array_map('strval', array_flip(self::choices($field))));
            $values = array_map(static fn($part) => $byText[mb_strtolower($part)] ?? $part, self::split($cell));

            return count($values) > 1 ? $values : $values[0];
        }

        // "99,5" as it is written in many countries. "1,250" is not clear and stays as it is
        if ($field->type === 'number' && preg_match('/^-?\d+,\d{1,2}$/D', $cell)) {
            return str_replace(',', '.', $cell);
        }

        return $cell;
    }

    /**
     * The values of a cell.
     *
     * @return  string[]
     */
    public static function split(string $cell): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode('|', $cell)), 'strlen')));
    }
}
