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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Extension\SafeContent;

/**
 * Reads and shows testimonials: for the article page and for the module mod_tz_portfolio_testimonials.
 *
 * A testimonial is a row in #__tz_portfolio_addon_data with the element "testimonial".
 * Its articles are in the value, because it can belong to several.
 */
class TestimonialsHelper
{
    public const ELEMENT = 'testimonial';

    /**
     * The add-on, when it is installed and enabled.
     */
    public static function addon(): ?object
    {
        $addon = AddonHelper::getPlugin('content', 'testimonials');

        return is_object($addon) && !empty($addon->id) ? $addon : null;
    }

    /**
     * The published testimonials.
     *
     * @param   array  $options  article (id), featured (bool), order (ordering, newest, oldest, random), limit
     *
     * @return  object[]
     */
    public static function items(array $options = []): array
    {
        $addon = self::addon();

        if (!$addon) {
            return [];
        }

        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $addonId = (int) $addon->id;
        $element = self::ELEMENT;
        $query   = $db->getQuery(true)
            ->select($db->quoteName(['id', 'value', 'ordering']))
            ->from($db->quoteName('#__tz_portfolio_addon_data'))
            ->where($db->quoteName('extension_id') . ' = :addon')
            ->where($db->quoteName('element') . ' = :element')
            ->where($db->quoteName('published') . ' = 1')
            ->bind(':addon', $addonId, ParameterType::INTEGER)
            ->bind(':element', $element);

        $article = (int) ($options['article'] ?? 0);
        $items   = [];

        foreach ((array) $db->setQuery($query)->loadObjectList() as $row) {
            $item           = SafeContent::data($row->value);
            $item->id       = (int) $row->id;
            $item->ordering = (int) $row->ordering;
            $item->project  = null;

            if ($item->quote === '' || ($article && !in_array($article, $item->articles, true))
                || (!empty($options['featured']) && !$item->featured)) {
                continue;
            }

            $items[] = $item;
        }

        switch ($options['order'] ?? 'ordering') {
            case 'random':
                shuffle($items);
                break;

            case 'newest':
                usort($items, static fn($a, $b) => $b->id <=> $a->id);
                break;

            case 'oldest':
                usort($items, static fn($a, $b) => $a->id <=> $b->id);
                break;

            default:
                usort($items, static fn($a, $b) => ($a->ordering <=> $b->ordering) ?: ($a->id <=> $b->id));
        }

        $limit = (int) ($options['limit'] ?? 0);

        return $limit > 0 ? array_slice($items, 0, $limit) : $items;
    }

    /**
     * Adds to each testimonial the first of its projects that the visitor may read.
     */
    public static function addProjects(array $items): void
    {
        $ids = array_values(array_unique(array_merge([], ...array_map(static fn($item) => $item->articles, $items))));

        if (!$ids) {
            return;
        }

        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $now    = Factory::getDate()->toSql();
        $null   = $db->getNullDate();
        $levels = array_map('intval', Factory::getApplication()->getIdentity()->getAuthorisedViewLevels());
        $query  = $db->getQuery(true)
            ->select($db->quoteName(['c.id', 'c.title', 'c.alias', 'c.language', 'm.catid']))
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
            ->bind([':now1', ':now2'], $now);

        $articles = $db->setQuery($query)->loadObjectList('id');

        foreach ($items as $item) {
            foreach ($item->articles as $id) {
                if (isset($articles[$id])) {
                    $article       = $articles[$id];
                    $item->project = (object) [
                        'title' => $article->title,
                        'link'  => Route::_(RouteHelper::getArticleRoute($article->id . ':' . $article->alias, $article->catid, $article->language), false),
                    ];
                    break;
                }
            }
        }
    }

    /**
     * The HTML of testimonials, with the CSS and the script it needs.
     *
     * @param   object[]  $items    The testimonials
     * @param   array     $options  style (grid, carousel), columns (1-3), rating (bool)
     */
    public static function render(array $items, array $options = []): string
    {
        if (!$items) {
            return '';
        }

        AddonHelper::loadLanguage('testimonials', 'content');

        $style   = ($options['style'] ?? '') === 'carousel' && count($items) > 1 ? 'carousel' : 'grid';
        $columns = max(1, min(3, (int) ($options['columns'] ?? 2)));
        $rating  = !empty($options['rating']);
        $wa      = Factory::getApplication()->getDocument()->getWebAssetManager();
        $name    = 'tzportfolio.content.testimonials';
        $base    = TZ_PortfolioUri::root() . '/add-ons/content/testimonials/';

        if (!$wa->assetExists('style', $name)) {
            $wa->registerStyle($name, $base . 'css/style.css', ['version' => 'auto']);
        }

        $wa->useStyle($name);

        if ($style === 'carousel') {
            if (!$wa->assetExists('script', $name)) {
                $wa->registerScript($name, $base . 'js/testimonials.js', ['version' => 'auto'], ['defer' => true]);
            }

            $wa->useScript($name);
        }

        ob_start();
        require COM_TZ_PORTFOLIO_ADDON_PATH . '/content/testimonials/tmpl/testimonials.php';

        return trim((string) ob_get_clean());
    }
}
