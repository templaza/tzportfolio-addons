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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper\ColumnsHelper;

/**
 * The articles as rows of a CSV file.
 */
class ExportModel extends BaseDatabaseModel
{
    // The controller needs it for the helpers
    public function getDatabase(): \Joomla\Database\DatabaseInterface
    {
        return parent::getDatabase();
    }

    /**
     * @return  object[]  id, title, level
     */
    public function getCategories(): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'title', 'level']))
            ->from($db->quoteName('#__tz_portfolio_categories'))
            ->where('parent_id > 0')
            ->where('published <> -2')
            ->order('lft');

        return $db->setQuery($query)->loadObjectList();
    }

    public function getTotal(): int
    {
        $db = $this->getDatabase();

        return (int) $db->setQuery($db->getQuery(true)->select('COUNT(*)')->from('#__tz_portfolio_content')->where('state <> -2'))->loadResult();
    }

    /**
     * The names of the columns, then one row for each article.
     *
     * @param   integer  $category  Only articles of this category, 0 for all
     * @param   string   $state     published, unpublished, archived, trashed, or an empty text for all but trashed
     * @param   boolean  $links     Full addresses for images, so another site can download them
     *
     * @return  \Generator
     */
    public function rows(int $category, string $state, bool $links): \Generator
    {
        $db     = $this->getDatabase();
        $fields = array_values(ColumnsHelper::fields($db));

        yield array_merge(ColumnsHelper::COLUMNS, array_map(static fn($field) => $field->column, $fields));

        $query = $db->getQuery(true)
            ->select('c.*')
            ->select($db->quoteName(['u.username', 'l.title', 'g.name', 'm.catid'], ['author', 'access_title', 'group_name', 'catid']))
            ->from($db->quoteName('#__tz_portfolio_content', 'c'))
            ->join('LEFT', $db->quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = c.id AND m.main = 1')
            ->join('LEFT', $db->quoteName('#__users', 'u') . ' ON u.id = c.created_by')
            ->join('LEFT', $db->quoteName('#__viewlevels', 'l') . ' ON l.id = c.access')
            ->join('LEFT', $db->quoteName('#__tz_portfolio_fieldgroups', 'g') . ' ON g.id = c.groupid')
            ->order('c.id');

        if ($category) {
            $query->where('EXISTS (SELECT 1 FROM ' . $db->quoteName('#__tz_portfolio_content_category_map', 'x') . ' WHERE x.contentid = c.id AND x.catid = ' . $category . ')');
        }

        $query->where(isset(ColumnsHelper::STATES[$state]) ? 'c.state = ' . ColumnsHelper::STATES[$state] : 'c.state <> -2');

        $names = $this->categoryNames();

        for ($start = 0; $items = $db->setQuery($query, $start, 100)->loadObjectList('id'); $start += 100) {
            $ids    = implode(',', array_map('intval', array_keys($items)));
            $others = $this->group('SELECT contentid, catid FROM #__tz_portfolio_content_category_map WHERE main = 0 AND contentid IN (' . $ids . ')');
            $tags   = $this->group('SELECT m.contentid, t.title FROM #__tz_portfolio_tag_content_map AS m INNER JOIN #__tz_portfolio_tags AS t ON t.id = m.tagsid WHERE m.contentid IN (' . $ids . ') ORDER BY m.id');
            $values = [];

            foreach ($db->setQuery('SELECT contentid, fieldsid, value FROM #__tz_portfolio_field_content_map WHERE contentid IN (' . $ids . ')')->loadRowList() as $value) {
                $values[$value[0]][$value[1]] = (string) $value[2];
            }

            foreach ($items as $id => $item) {
                $media = json_decode((string) $item->media, true) ?: [];
                $row   = [
                    'id'                   => $id,
                    'title'                => $item->title,
                    'alias'                => $item->alias,
                    'category'             => $names[$item->catid] ?? '',
                    'secondary_categories' => implode(ColumnsHelper::SEPARATOR, array_filter(array_map(static fn($catid) => $names[$catid] ?? '', $others[$id] ?? []))),
                    'tags'                 => implode(ColumnsHelper::SEPARATOR, $tags[$id] ?? []),
                    'state'                => array_search((int) $item->state, ColumnsHelper::STATES, true) ?: 'unpublished',
                    'featured'             => (int) $item->featured === 1 ? 1 : 0,
                    'access'               => $item->access_title,
                    'language'             => $item->language,
                    'created'              => $this->date($item->created),
                    'publish_up'           => $this->date($item->publish_up),
                    'publish_down'         => $this->date($item->publish_down),
                    'author'               => $item->author,
                    'introtext'            => $item->introtext,
                    'fulltext'             => $item->fulltext,
                    'type'                 => $item->type,
                    'image'                => $this->image((string) ($media['image']['url'] ?? ''), $links),
                    'image_caption'        => $media['image']['caption'] ?? '',
                    'gallery'              => implode(ColumnsHelper::SEPARATOR, array_filter(array_map(fn($name) => $this->galleryImage((string) $name, $id, $links), (array) ($media['image_gallery']['url'] ?? [])))),
                    'video'                => $this->video((array) ($media['video'] ?? [])),
                    'metadesc'             => $item->metadesc,
                    'metakey'              => $item->metakey,
                    'field_group'          => $item->group_name,
                ];

                foreach ($fields as $field) {
                    $row[$field->column] = ColumnsHelper::toCell($field, $values[$id][$field->id] ?? '');
                }

                yield array_map(static fn($cell) => is_scalar($cell) ? (string) $cell : '', $row);
            }
        }
    }

    /**
     * Rows of two columns, grouped by the first one.
     */
    private function group(string $query): array
    {
        $groups = [];

        foreach ($this->getDatabase()->setQuery($query)->loadRowList() as $row) {
            $groups[$row[0]][] = $row[1];
        }

        return $groups;
    }

    /**
     * Every category with its parents: "Architecture > Hotels".
     *
     * @return  string[]  id => name
     */
    private function categoryNames(): array
    {
        $names = [];
        $db    = $this->getDatabase();

        foreach ($db->setQuery('SELECT id, parent_id, title FROM #__tz_portfolio_categories WHERE parent_id > 0 ORDER BY lft')->loadObjectList() as $item) {
            $names[$item->id] = (isset($names[$item->parent_id]) ? $names[$item->parent_id] . ColumnsHelper::LEVEL : '') . $item->title;
        }

        return $names;
    }

    /**
     * A stored date in the time zone of the site.
     */
    private function date(?string $date): string
    {
        if (!$date || str_starts_with($date, '0000')) {
            return '';
        }

        return Factory::getDate($date)->setTimezone(new \DateTimeZone(Factory::getApplication()->get('offset', 'UTC')))->format('Y-m-d H:i:s', true);
    }

    /**
     * The original of an image: it is stored next to the address in the article as name_o.ext.
     */
    private function image(string $url, bool $links): string
    {
        $url = ltrim($url, '/');
        $dot = strrpos($url, '.');

        if ($url === '' || $dot === false) {
            return '';
        }

        $original = substr($url, 0, $dot) . '_o' . substr($url, $dot);

        return $this->address(is_file(JPATH_ROOT . '/' . $original) ? $original : $url, $links);
    }

    private function galleryImage(string $name, int $id, bool $links): string
    {
        if ($name === '') {
            return '';
        }

        return str_contains($name, '/') ? $this->image($name, $links) : $this->address('images/tz_portfolio/image_gallery/' . $id . '/' . $name, $links);
    }

    private function address(string $path, bool $links): string
    {
        return $links ? Uri::root() . implode('/', array_map('rawurlencode', explode('/', $path))) : $path;
    }

    private function video(array $video): string
    {
        $code = trim((string) ($video['code'] ?? ''));

        if ($code === '') {
            return '';
        }

        switch ($video['type'] ?? '') {
            case 'youtube':
                return 'https://www.youtube.com/watch?v=' . $code;
            case 'vimeo':
                return 'https://vimeo.com/' . $code;
        }

        return '';
    }
}
