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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/**
 * Reads what a card of a project shows.
 */
class ProjectsHelper
{
    /**
     * The projects that the visitor may see, the newest first.
     *
     * @param   int[]  $ids  The ids of the articles
     *
     * @return  object[]  By id: id, title, link, category, image
     */
    public static function get(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));

        if (!$ids) {
            return [];
        }

        $app    = Factory::getApplication();
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $now    = Factory::getDate()->toSql();
        $null   = $db->getNullDate();
        $levels = array_map('intval', $app->getIdentity()->getAuthorisedViewLevels());
        $query  = $db->getQuery(true)
            ->select($db->quoteName(['c.id', 'c.title', 'c.alias', 'c.language', 'c.media', 'm.catid']))
            ->select($db->quoteName(['cc.title', 'cc.alias'], ['category', 'category_alias']))
            ->from($db->quoteName('#__tz_portfolio_content', 'c'))
            ->join('INNER', $db->quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = c.id AND m.main = 1')
            ->join('INNER', $db->quoteName('#__tz_portfolio_categories', 'cc') . ' ON cc.id = m.catid')
            ->where('c.state = 1')
            ->where('cc.published = 1')
            ->whereIn('c.access', $levels)
            ->whereIn('cc.access', $levels)
            ->whereIn('c.id', $ids)
            ->where('(c.publish_up IS NULL OR c.publish_up = :null1 OR c.publish_up <= :now1)')
            ->where('(c.publish_down IS NULL OR c.publish_down = :null2 OR c.publish_down >= :now2)')
            ->bind([':null1', ':null2'], $null)
            ->bind([':now1', ':now2'], $now)
            ->order('c.created DESC, c.id DESC');

        if ($app->isClient('site') && $app->getLanguageFilter()) {
            $query->whereIn('c.language', [$app->getLanguage()->getTag(), '*'], ParameterType::STRING);
        }

        $projects = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $projects[(int) $row->id] = (object) [
                'id'       => (int) $row->id,
                'title'    => $row->title,
                'link'     => Route::_(RouteHelper::getArticleRoute($row->id . ':' . $row->alias, $row->catid . ':' . $row->category_alias, $row->language), false),
                'category' => $row->category,
                'image'    => self::image((string) $row->media),
            ];
        }

        return $projects;
    }

    /**
     * An image for the card: from the Image media type, or the first one of the Image Gallery.
     */
    private static function image(string $media): string
    {
        $media = json_decode($media, true);
        $urls  = [$media['image']['url'] ?? '', ((array) ($media['image_gallery']['url'] ?? []))[0] ?? ''];

        foreach ($urls as $url) {
            $url = is_string($url) ? ltrim($url, '/') : '';
            $dot = strrpos($url, '.');

            if ($url === '' || $dot === false || str_contains($url, '..')) {
                continue;
            }

            // Sizes are stored next to the original as name_<size>.ext
            foreach (['_m', '_l', '_o', '_s', ''] as $size) {
                $file = substr($url, 0, $dot) . $size . substr($url, $dot);

                if (is_file(JPATH_ROOT . '/' . $file)) {
                    return Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', $file)));
                }
            }
        }

        return '';
    }
}
