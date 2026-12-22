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
use Joomla\Database\DatabaseInterface;

/**
 * The items of SP Simple Portfolio, and which of them are already in TZ Portfolio
 * (table addon_meta: data_id is the article, meta_id the item).
 */
class SourceHelper
{
    public const KEY    = '_import_export_spsimpleportfolio';

    private const ITEMS = '#__spsimpleportfolio_items';
    private const TAGS  = '#__spsimpleportfolio_tags';

    public static function exists(DatabaseInterface $db): bool
    {
        return in_array(str_replace('#__', $db->getPrefix(), self::ITEMS), $db->getTableList(), true);
    }

    public static function forget(DatabaseInterface $db, int $article): void
    {
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__tz_portfolio_addon_meta'))
            ->where('data_id = ' . $article)
            ->where('meta_key = ' . $db->quote(self::KEY));
        $db->setQuery($query)->execute();
    }

    public static function log(DatabaseInterface $db, int $addon, int $article, int $item): void
    {
        $row = (object) ['addon_id' => $addon, 'data_id' => $article, 'meta_id' => $item, 'meta_key' => self::KEY];
        $db->insertObject('#__tz_portfolio_addon_meta', $row);
    }

    /**
     * Items that were not imported yet. Versions before 1.4 of SP Simple Portfolio had other column names.
     */
    private static function query(DatabaseInterface $db, string $select, array $skip)
    {
        $columns = $db->getTableColumns(self::ITEMS);
        $id      = isset($columns['id']) ? 'id' : 'spsimpleportfolio_item_id';
        $query   = $db->getQuery(true)
            ->select($select)
            ->from($db->quoteName(self::ITEMS, 's'))
            ->where('NOT EXISTS (SELECT 1 FROM ' . $db->quoteName('#__tz_portfolio_addon_meta', 'm')
                . ' WHERE m.meta_id = s.' . $id . ' AND m.meta_key = ' . $db->quote(self::KEY) . ')')
            ->order('s.' . $id);

        if ($skip) {
            $query->whereNotIn('s.' . $id, array_map('intval', $skip));
        }

        return $query;
    }

    public static function total(DatabaseInterface $db, array $skip = []): int
    {
        return (int) $db->setQuery(self::query($db, 'COUNT(*)', $skip)->clear('order'))->loadResult();
    }

    /**
     * The next items as rows of the importer.
     *
     * @param   array  $options  client, website: the id of the text field that takes this value, or 0
     *
     * @return  array[]  item id => row
     */
    public static function rows(DatabaseInterface $db, int $limit, array $skip, array $options): array
    {
        $rows   = [];
        $states = array_flip(ColumnsHelper::STATES);
        $fields = [];

        foreach (ColumnsHelper::fields($db) as $key => $field) {
            $fields[(int) $field->id] = $key;
        }

        foreach ($db->setQuery(self::query($db, 's.*', $skip), 0, $limit)->loadObjectList() as $item) {
            $get = static function (string ...$names) use ($item) {
                foreach ($names as $name) {
                    if (isset($item->$name)) {
                        return (string) $item->$name;
                    }
                }

                return '';
            };
            $row = [
                'title'     => $get('title'),
                'alias'     => $get('alias'),
                'category'  => self::category($db, (int) $get('catid', 'category_id')),
                'tags'      => implode(ColumnsHelper::SEPARATOR, self::tags($db, $get('tagids', 'spsimpleportfolio_tag_id'))),
                'state'     => $states[(int) $get('published', 'enabled')] ?? 'unpublished',
                'access'    => $get('access'),
                'language'  => $get('language') ?: '*',
                'created'   => self::localDate($get('created', 'created_on')),
                'author'    => (int) $get('created_by') ?: '',
                'introtext' => $get('description'),
                'image'     => explode('#', $get('image'), 2)[0],
                'video'     => $get('video'),
            ];

            foreach (['client' => $get('client'), 'website' => $get('url')] as $name => $value) {
                if ($value !== '' && isset($fields[(int) ($options[$name] ?? 0)])) {
                    $row[$fields[(int) $options[$name]]] = $value;
                }
            }

            $rows[(int) $get('id', 'spsimpleportfolio_item_id')] = $row;
        }

        return $rows;
    }

    /**
     * The importer reads dates in the time zone of the site.
     */
    private static function localDate(string $date): string
    {
        if ($date === '' || str_starts_with($date, '0000')) {
            return '';
        }

        return Factory::getDate($date)->setTimezone(new \DateTimeZone(Factory::getApplication()->get('offset', 'UTC')))->format('Y-m-d H:i:s', true);
    }

    private static function category(DatabaseInterface $db, int $id): string
    {
        $query = $db->getQuery(true)
            ->select('p.title')
            ->from($db->quoteName('#__categories', 'c'))
            ->join('INNER', $db->quoteName('#__categories', 'p') . ' ON p.lft <= c.lft AND p.rgt >= c.rgt AND p.level > 0')
            ->where('c.id = ' . $id)
            ->order('p.lft');

        return implode(ColumnsHelper::LEVEL, $db->setQuery($query)->loadColumn());
    }

    private static function tags(DatabaseInterface $db, string $value): array
    {
        $ids = json_decode($value, true);
        $ids = array_filter(array_map('intval', is_array($ids) ? $ids : preg_split('/\D+/', $value)));

        if (!$ids) {
            return [];
        }

        $columns = $db->getTableColumns(self::TAGS);
        $query   = $db->getQuery(true)
            ->select('title')
            ->from($db->quoteName(self::TAGS))
            ->whereIn(isset($columns['id']) ? 'id' : 'spsimpleportfolio_tag_id', $ids);

        return $db->setQuery($query)->loadColumn();
    }
}
