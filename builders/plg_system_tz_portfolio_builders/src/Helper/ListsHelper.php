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

namespace TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

/**
 * The lists that an editor picks from: categories, tags, projects and extra fields.
 */
class ListsHelper
{
    /**
     * @return  array  Titles by id
     */
    public static function categories(): array
    {
        return self::load('categories', static function (DatabaseInterface $db) {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'title', 'level']))
                ->from($db->quoteName('#__tz_portfolio_categories'))
                ->where($db->quoteName('extension') . ' = ' . $db->quote('com_tz_portfolio'))
                ->where($db->quoteName('published') . ' = 1')
                ->where($db->quoteName('level') . ' > 0')
                ->order($db->quoteName('lft'));

            $list = [];
            $path = [];

            // "Parent / Child", because not every builder keeps the order of the list
            foreach ($db->setQuery($query)->loadObjectList() as $row) {
                $path   = \array_slice($path, 0, max(0, (int) $row->level - 1));
                $path[] = $row->title;

                $list[(int) $row->id] = implode(' / ', $path);
            }

            return $list;
        });
    }

    public static function tags(): array
    {
        return self::load('tags', static function (DatabaseInterface $db) {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'title']))
                ->from($db->quoteName('#__tz_portfolio_tags'))
                ->where($db->quoteName('published') . ' = 1')
                ->order($db->quoteName('title'));

            return $db->setQuery($query)->loadAssocList('id', 'title');
        });
    }

    /**
     * The newest 500 projects. A longer list would make the window of a builder slow.
     */
    public static function projects(): array
    {
        return self::load('projects', static function (DatabaseInterface $db) {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'title']))
                ->from($db->quoteName('#__tz_portfolio_content'))
                ->where($db->quoteName('state') . ' = 1')
                ->order($db->quoteName('created') . ' DESC, ' . $db->quoteName('id') . ' DESC');

            return $db->setQuery($query, 0, 500)->loadAssocList('id', 'title');
        });
    }

    public static function fields(): array
    {
        return self::load('fields', static function (DatabaseInterface $db) {
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'title']))
                ->from($db->quoteName('#__tz_portfolio_fields'))
                ->where($db->quoteName('published') . ' = 1')
                ->order($db->quoteName('ordering') . ', ' . $db->quoteName('id'));

            return $db->setQuery($query)->loadAssocList('id', 'title');
        });
    }

    private static function load(string $name, callable $read): array
    {
        static $lists = [];

        if (!isset($lists[$name])) {
            $lists[$name] = [];

            if (ProjectsHelper::isReady()) {
                try {
                    $lists[$name] = (array) $read(Factory::getContainer()->get(DatabaseInterface::class));
                } catch (\RuntimeException $e) {
                    // The window of the builder opens without this list
                    Factory::getApplication()->enqueueMessage($e->getMessage(), 'warning');
                }
            }
        }

        return $lists[$name];
    }
}
