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

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Password\Site\Helper\PasswordHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ExtraFieldsFrontHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/**
 * Finds projects for the builders.
 */
class ProjectsHelper
{
    /**
     * Sizes that TZ Portfolio stores next to the original as name_<size>.ext, by what a builder asks for.
     */
    private const SIZES = [
        'small'  => ['_s', '_m', '_o', ''],
        'medium' => ['_m', '_l', '_o', '_s', ''],
        'large'  => ['_l', '_xl', '_o', '_m', ''],
        'full'   => ['_o', '', '_xl', '_l', '_m'],
    ];

    /**
     * The values that the builders offer for the order.
     */
    public const ORDERS = ['newest', 'oldest', 'title', 'hits', 'ordering', 'random'];

    public static function isReady(): bool
    {
        static $ready;

        if ($ready === null) {
            $ready = ComponentHelper::isEnabled('com_tz_portfolio');

            if ($ready) {
                Factory::getApplication()->bootComponent('com_tz_portfolio');
            }
        }

        return $ready;
    }

    /**
     * The projects that the visitor may see.
     *
     * @param   array  $options  ids, categories, subcategories, tags, featured (only|hide), related, order, limit,
     *                           offset, fields (true for all fields, or a list of ids)
     *
     * @return  object[]
     */
    public static function find(array $options = []): array
    {
        if (!self::isReady()) {
            return [];
        }

        $ids        = self::ids($options['ids'] ?? []);

        // Picked by hand, but nothing is picked yet
        if (isset($options['ids']) && !$ids) {
            return [];
        }

        $categories = self::ids($options['categories'] ?? []);
        $tags       = self::ids($options['tags'] ?? []);
        $current    = self::current();
        $db         = Factory::getContainer()->get(DatabaseInterface::class);
        $query      = self::query($db);

        if ($ids) {
            $query->whereIn('c.id', $ids);
        } else {
            if ($current) {
                $query->where('c.id <> :current')->bind(':current', $current, ParameterType::INTEGER);
            }

            if (!empty($options['related'])) {
                if (!$current) {
                    return [];
                }

                $categories = self::categoriesOf($db, $current);
            } elseif ($categories && !empty($options['subcategories'])) {
                $categories = self::withChildren($db, $categories);
            }

            if ($categories) {
                $sub = $db->getQuery(true)
                    ->select('mc.contentid')
                    ->from($db->quoteName('#__tz_portfolio_content_category_map', 'mc'))
                    ->where('mc.catid IN (' . implode(',', $categories) . ')');
                $query->where('c.id IN (' . $sub . ')');
            }

            if ($tags) {
                $sub = $db->getQuery(true)
                    ->select('mt.contentid')
                    ->from($db->quoteName('#__tz_portfolio_tag_content_map', 'mt'))
                    ->where('mt.tagsid IN (' . implode(',', $tags) . ')');
                $query->where('c.id IN (' . $sub . ')');
            }

            if (\in_array($options['featured'] ?? '', ['only', 'hide'], true)) {
                $query->where('c.featured = ' . ($options['featured'] === 'only' ? 1 : 0));
            }
        }

        $query->order(match ($options['order'] ?? 'newest') {
            'oldest'   => 'c.created ASC, c.id ASC',
            'title'    => 'c.title ASC, c.id ASC',
            'hits'     => 'c.hits DESC, c.id DESC',
            'ordering' => 'cc.lft ASC, c.ordering ASC, c.id DESC',
            'random'   => $query->rand(),
            default    => 'c.created DESC, c.id DESC',
        });

        $limit = min(100, max(1, (int) ($options['limit'] ?? 6)));
        $rows  = $db->setQuery($query, max(0, (int) ($options['offset'] ?? 0)), $ids ? 0 : $limit)->loadObjectList('id');

        // Picked by hand: keep the order of the editor
        if ($ids) {
            $rows = array_filter(array_map(static fn($id) => $rows[$id] ?? null, $ids));
        }

        $rows = array_values($rows);
        self::addTags($db, $rows);

        return array_map(static fn($row) => self::project($row, $options['fields'] ?? []), $rows);
    }

    /**
     * One project, or the project of this page when there is no id.
     */
    public static function one(int $id, array $options = []): ?object
    {
        if (!self::isReady()) {
            return null;
        }

        $id = $id ?: self::current();

        return $id ? (self::find(['ids' => [$id]] + $options)[0] ?? null) : null;
    }

    /**
     * The id of the project whose page this is, or 0.
     */
    public static function current(): int
    {
        $input = Factory::getApplication()->getInput();

        return $input->getCmd('option') === 'com_tz_portfolio' && $input->getCmd('view') === 'article' ? $input->getInt('id') : 0;
    }

    /**
     * An image of a project as a path below the root of the site, or an empty string.
     */
    public static function image(object $project, string $size = 'medium'): string
    {
        $media = json_decode((string) ($project->media ?? ''), true);
        $urls  = [$media['image']['url'] ?? '', ((array) ($media['image_gallery']['url'] ?? []))[0] ?? ''];

        foreach ($urls as $url) {
            $url = \is_string($url) ? ltrim($url, '/') : '';
            $dot = strrpos($url, '.');

            if ($url === '' || $dot === false || str_contains($url, '..')) {
                continue;
            }

            foreach (self::SIZES[$size] ?? self::SIZES['medium'] as $suffix) {
                $file = substr($url, 0, $dot) . $suffix . substr($url, $dot);

                if (is_file(JPATH_ROOT . '/' . $file)) {
                    return $file;
                }
            }
        }

        return '';
    }

    /**
     * Whole numbers above 0 from an array, from text such as "3,5", or from the picked options of Astroid, which are
     * pairs of value and text.
     *
     * @return  int[]
     */
    public static function ids($value): array
    {
        if (\is_object($value)) {
            $value = get_object_vars($value);
        }

        if (!\is_array($value)) {
            $value = preg_split('/[^0-9]+/', (string) $value);
        }

        $ids = array_map(static function ($id) {
            $id = \is_array($id) || \is_object($id) ? (((array) $id)['value'] ?? 0) : $id;

            return is_scalar($id) ? (int) $id : 0;
        }, $value);

        return array_values(array_unique(array_filter($ids, static fn($id) => $id > 0)));
    }

    private static function query(DatabaseInterface $db): DatabaseQuery
    {
        $app    = Factory::getApplication();
        $now    = Factory::getDate()->toSql();
        $null   = $db->getNullDate();
        $user   = $app->getIdentity();
        $levels = array_map('intval', $user ? $user->getAuthorisedViewLevels() : [1]);
        $query  = $db->getQuery(true)
            ->select('c.*')
            ->select($db->quoteName(['m.catid', 'cc.title', 'cc.alias', 'cc.language'], ['catid', 'category', 'category_alias', 'category_language']))
            ->select($db->quoteName('u.name', 'author'))
            ->from($db->quoteName('#__tz_portfolio_content', 'c'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = c.id AND m.main = 1')
            ->join('INNER', $db->quoteName('#__tz_portfolio_categories', 'cc') . ' ON cc.id = m.catid')
            ->join('LEFT', $db->quoteName('#__users', 'u') . ' ON u.id = c.created_by')
            ->where('c.state = 1')
            ->where('cc.published = 1')
            ->whereIn('c.access', $levels)
            ->whereIn('cc.access', $levels)
            ->where('(c.publish_up IS NULL OR c.publish_up = :null1 OR c.publish_up <= :now1)')
            ->where('(c.publish_down IS NULL OR c.publish_down = :null2 OR c.publish_down >= :now2)')
            ->bind([':null1', ':null2'], $null)
            ->bind([':now1', ':now2'], $now);

        if ($app->isClient('site') && $app->getLanguageFilter()) {
            $query->whereIn('c.language', [$app->getLanguage()->getTag(), '*'], ParameterType::STRING);
        }

        return $query;
    }

    private static function project(object $row, $fields): object
    {
        $hidden = self::hidden((int) $row->id);

        return (object) [
            'id'            => (int) $row->id,
            'title'         => $row->title,
            'link'          => Route::_(RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $row->catid . ':' . $row->category_alias, $row->language), false),
            'category'      => $row->category,
            'category_link' => Route::_(RouteHelper::getCategoryRoute($row->catid . ':' . $row->category_alias, $row->category_language), false),
            'tags'          => $row->tags,
            'created'       => $row->created,
            'author'        => ($row->created_by_alias ?? '') !== '' ? $row->created_by_alias : (string) $row->author,
            'hits'          => (int) $row->hits,
            'featured'      => (bool) $row->featured,
            'introtext'     => $hidden ? '' : (string) $row->introtext,
            'fulltext'      => $hidden ? '' : (string) ($row->fulltext ?? ''),
            'media'         => \in_array('media', $hidden, true) ? '' : $row->media,
            'fields'        => $fields && !$hidden ? self::fields($row, $fields) : [],
        ];
    }

    /**
     * What a visitor may not see of a project that the add-on Password locks: always the text and the extra fields,
     * and the image when the add-on hides an image add-on in the lists.
     *
     * @return  string[]
     */
    private static function hidden(int $id): array
    {
        static $addon, $media;

        $addon ??= AddonHelper::getInstance('content', 'password') ?: false;

        if (!$addon || !class_exists(PasswordHelper::class) || !PasswordHelper::isLocked($id)) {
            return [];
        }

        if ($media === null) {
            $plugin = AddonHelper::getPlugin('content', 'password');
            $chosen = self::ids((new Registry($plugin->params ?? ''))->get('ado_ct_cat_protect_addons', []));
            $images = [];

            foreach (['image', 'image_gallery'] as $name) {
                $images[] = (int) (AddonHelper::getPlugin('mediatype', $name)->id ?? 0);
            }

            $media = array_intersect($chosen, $images) ? ['media'] : [];
        }

        return ['text', ...$media];
    }

    /**
     * The extra fields of a project, with the values as the lists of TZ Portfolio show them.
     *
     * @param   true|array  $wanted  All fields, or a list of ids in the order to show
     *
     * @return  object[]  By id: id, title, value (HTML)
     */
    private static function fields(object $row, $wanted): array
    {
        $fields = [];

        foreach (ExtraFieldsFrontHelper::getExtraFields($row) ?: [] as $field) {
            $value = trim((string) $field->getListing());

            if ($value !== '') {
                $fields[(int) $field->id] = (object) ['id' => (int) $field->id, 'title' => $field->getTitle(), 'value' => $value];
            }
        }

        if ($wanted === true) {
            return $fields;
        }

        $sorted = [];

        foreach (self::ids($wanted) as $id) {
            if (isset($fields[$id])) {
                $sorted[$id] = $fields[$id];
            }
        }

        return $sorted;
    }

    private static function addTags(DatabaseInterface $db, array $rows): void
    {
        $byId = [];

        foreach ($rows as $row) {
            $row->tags             = [];
            $byId[(int) $row->id] = $row;
        }

        if (!$byId) {
            return;
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName(['mt.contentid', 't.id', 't.title', 't.alias']))
            ->from($db->quoteName('#__tz_portfolio_tag_content_map', 'mt'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_tags', 't') . ' ON t.id = mt.tagsid')
            ->where('t.published = 1')
            ->whereIn('mt.contentid', array_keys($byId))
            ->order('t.title ASC');

        foreach ($db->setQuery($query)->loadObjectList() as $tag) {
            $byId[(int) $tag->contentid]->tags[] = $tag->title;
        }
    }

    /**
     * @return  int[]
     */
    private static function categoriesOf(DatabaseInterface $db, int $id): array
    {
        $query = $db->getQuery(true)
            ->select($db->quoteName('catid'))
            ->from($db->quoteName('#__tz_portfolio_content_category_map'))
            ->where($db->quoteName('contentid') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return self::ids($db->setQuery($query)->loadColumn()) ?: [-1];
    }

    /**
     * @return  int[]
     */
    private static function withChildren(DatabaseInterface $db, array $categories): array
    {
        $query = $db->getQuery(true)
            ->select('DISTINCT child.id')
            ->from($db->quoteName('#__tz_portfolio_categories', 'parent'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_categories', 'child') . ' ON child.lft >= parent.lft AND child.rgt <= parent.rgt')
            ->whereIn('parent.id', $categories);

        return self::ids($db->setQuery($query)->loadColumn()) ?: [-1];
    }
}
