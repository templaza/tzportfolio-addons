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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\FormHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\LeadsHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Extension\SafeContent;

/**
 * The buttons and the page of the shortlist.
 */
class ShortlistHelper
{
    /**
     * The add-on, when it is installed and enabled.
     */
    public static function addon(): ?object
    {
        $addon = AddonHelper::getPlugin('content', 'shortlist');

        return is_object($addon) && !empty($addon->id) ? $addon : null;
    }

    public static function params(): Registry
    {
        return new Registry(self::addon()->params ?? null);
    }

    /**
     * The address of the page with the list.
     */
    public static function url(string $vars = ''): string
    {
        $addon = (int) (self::addon()->id ?? 0);
        $item  = self::menuItem($addon);

        return Route::_('index.php?option=com_tz_portfolio&view=addon&addon_id=' . $addon . '&addon_view=shortlist' . $vars . ($item ? '&Itemid=' . $item : ''), false);
    }

    /**
     * The menu item of the page of this add-on, for the language of the visitor.
     */
    private static function menuItem(int $addon): int
    {
        $app   = Factory::getApplication();
        $found = 0;

        foreach ($app->getMenu('site')->getItems('component', 'com_tz_portfolio') ?: [] as $item) {
            if (($item->query['view'] ?? '') === 'addon' && (int) ($item->query['addon_id'] ?? 0) === $addon
                && ($item->query['addon_view'] ?? '') === 'shortlist') {
                if ($item->language === $app->getLanguage()->getTag()) {
                    return (int) $item->id;
                }

                $found = $found ?: (int) $item->id;
            }
        }

        return $found;
    }

    /**
     * The button that adds a project to the list or removes it. The script shows it and sets its state.
     *
     * @param   string  $style  image (a round button on the image of a card), text or article
     */
    public static function button(int $id, string $title, string $style): string
    {
        return '<div class="tz-shortlist tz-shortlist--' . $style . '"><button type="button" class="tz-shortlist__button" hidden data-tz-shortlist="' . $id
            . '" data-tz-title="' . SafeContent::escape($title) . '">'
            . '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 20.3 4.6 13a4.9 4.9 0 0 1 0-6.9 4.8 4.8 0 0 1 6.8 0l.6.6.6-.6a4.8 4.8 0 0 1 6.8 0 4.9 4.9 0 0 1 0 6.9z"/></svg>'
            . '<span class="tz-shortlist__text"></span></button></div>';
    }

    public static function loadAssets(): void
    {
        static $loaded = false;

        if ($loaded) {
            return;
        }

        $loaded = true;
        AddonHelper::loadLanguage('shortlist', 'content');

        $doc  = Factory::getApplication()->getDocument();
        $wa   = $doc->getWebAssetManager();
        $name = 'tzportfolio.content.shortlist';
        $base = TZ_PortfolioUri::root() . '/add-ons/content/shortlist/';

        $wa->registerAndUseStyle($name, $base . 'css/style.css', ['version' => 'auto'])
            ->registerAndUseScript($name, $base . 'js/shortlist.js', ['version' => 'auto'], ['defer' => true], ['core']);

        $floating = (string) self::params()->get('shortlist_floating', 'left');
        $doc->addScriptOptions('tz_portfolio.shortlist', [
            'key'      => 'tz-shortlist:' . Uri::root(true),
            'url'      => self::url(),
            'items'    => self::url('&addon_task=shortlist.items'),
            'max'      => SafeContent::MAX,
            'floating' => in_array($floating, ['left', 'right'], true) ? $floating : '',
        ]);

        foreach (['ADD', 'ADDED', 'ADD_LABEL', 'REMOVE_LABEL', 'TITLE', 'OPEN_LABEL', 'FULL', 'REMOVED', 'REMOVED_ALL', 'UNDO', 'COPIED', 'COPY_PROMPT', 'ERROR_LOAD'] as $key) {
            Text::script('PLG_CONTENT_SHORTLIST_' . $key);
        }
    }

    /**
     * The projects of a list that the visitor may see, in the order of the list.
     *
     * @param   int[]  $ids
     *
     * @return  object[]  See ProjectsHelper
     */
    public static function projects(array $ids): array
    {
        $projects = ProjectsHelper::get($ids);

        return array_values(array_filter(array_map(static fn($id) => $projects[$id] ?? null, $ids)));
    }

    /**
     * What a request is about: the project, or "3 projects".
     */
    public static function title(array $projects): string
    {
        return count($projects) === 1 ? $projects[0]->title : Text::plural('PLG_CONTENT_SHORTLIST_N_PROJECTS', count($projects));
    }

    /**
     * The cards of projects.
     */
    public static function cards(array $projects): string
    {
        ob_start();
        require COM_TZ_PORTFOLIO_ADDON_PATH . '/content/shortlist/tmpl/cards.php';

        return trim((string) ob_get_clean());
    }

    /**
     * Whether the page can offer the request form of the add-on Leads (1.1.0 or later).
     */
    public static function hasForm(): bool
    {
        if (!(int) self::params()->get('shortlist_request', 1)) {
            return false;
        }

        AddonHelper::importPlugin('content', 'leads');

        return class_exists(FormHelper::class) && LeadsHelper::addon();
    }
}
