<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Link\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Cleans the link stored with an article and renders it.
 */
class LinkHelper
{
    /**
     * Returns the URL when it is safe to print in a href, an empty string otherwise.
     * Only http(s), mailto, tel and relative URLs are accepted.
     */
    public static function cleanUrl($url)
    {
        $url    = is_scalar($url) ? trim((string) $url) : '';

        if($url === '' || preg_match('/[\x00-\x20<>"\'`\\\\]/', $url)){
            return '';
        }

        if(preg_match('#^([a-z][a-z0-9+.\-]*):#i', $url, $match)){
            return in_array(strtolower($match[1]), array('http', 'https', 'mailto', 'tel'), true) ? $url : '';
        }

        // A URL without a scheme: relative to the site, or protocol relative
        return $url;
    }

    public static function cleanFollow($value)
    {
        return $value === 'nofollow' ? 'nofollow' : 'follow';
    }

    public static function cleanTarget($value)
    {
        return $value === '_parent' ? '_parent' : '_blank';
    }

    /**
     * Returns the link of an article ready for a template, or null when there is no valid link.
     *
     * @return  object|null  With url, title, rel and target (already cleaned, not escaped)
     */
    public static function prepare($link)
    {
        if(!$link){
            return null;
        }

        $link   = (object) $link;
        $url    = self::cleanUrl($link -> url ?? '');

        if($url === ''){
            return null;
        }

        $title  = isset($link -> title) && is_scalar($link -> title) ? trim(strip_tags((string) $link -> title)) : '';
        $target = self::cleanTarget($link -> target ?? '_blank');
        $rel    = self::cleanFollow($link -> follow ?? 'follow') === 'nofollow' ? array('nofollow') : array();

        if($target === '_blank'){
            // A page opened in a new window must not get a handle on this one
            $rel[]  = 'noopener';
        }

        return (object) array(
            'url'       => $url,
            'title'     => $title !== '' ? $title : $url,
            'rel'       => implode(' ', $rel),
            'target'    => $target,
        );
    }

    public static function useAssets()
    {
        $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

        if(!$wa -> assetExists('style', 'tzportfolio.mediatype.link')){
            $wa -> registerStyle('tzportfolio.mediatype.link', TZ_PortfolioUri::root()
                . '/add-ons/mediatype/link/css/link.css', array('version' => 'auto'));
        }
        $wa -> useStyle('tzportfolio.mediatype.link');
    }

    /**
     * Renders the heading with the link.
     */
    public static function render($link)
    {
        if(!$link){
            return '';
        }

        $esc    = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };

        return '<h3 class="title">'
            . '<svg class="tz-link-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="1em" height="1em"'
            . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"'
            . ' aria-hidden="true" focusable="false"><path d="M10 13a5 5 0 0 0 7.07 0l3-3a5 5 0 0 0-7.07-7.07l-1.5 1.5"/>'
            . '<path d="M14 11a5 5 0 0 0-7.07 0l-3 3a5 5 0 0 0 7.07 7.07l1.5-1.5"/></svg>'
            . '<a href="' . $esc($link -> url) . '"'
            . ($link -> rel !== '' ? ' rel="' . $esc($link -> rel) . '"' : '')
            . ' target="' . $esc($link -> target) . '">' . $esc($link -> title) . '</a>'
            . '</h3>';
    }

    /**
     * Returns the intro text of an article, cut to the limit of the listing when there is one.
     */
    public static function intro($item, $params)
    {
        if(!$item || !isset($item -> introtext) || trim((string) $item -> introtext) === ''){
            return '';
        }

        $limit  = $params ? (int) $params -> get('tz_article_intro_limit', 0) : 0;

        if($limit > 0){
            return '<p>' . HTMLHelper::_('string.truncate', $item -> introtext, $limit, true, false) . '</p>';
        }

        return $item -> introtext;
    }
}
