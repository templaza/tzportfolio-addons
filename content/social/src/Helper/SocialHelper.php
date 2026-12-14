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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Social\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;

/**
 * Builds the share links. Plain links are used: no script of the networks is loaded,
 * so a visitor is not tracked before choosing to share.
 */
class SocialHelper
{
    /**
     * The networks: option name, language key suffix and share address
     * ({url}, {title} and {image} are replaced by encoded values).
     */
    const NETWORKS  = array(
        'facebook'  => array('show_facebook_button', 'https://www.facebook.com/sharer/sharer.php?u={url}'),
        'twitter'   => array('show_twitter_button', 'https://twitter.com/intent/tweet?url={url}&text={title}'),
        'pinterest' => array('show_pinterest_button', 'https://www.pinterest.com/pin/create/button/?url={url}&description={title}{image}'),
        'linkedin'  => array('show_linkedin_button', 'https://www.linkedin.com/sharing/share-offsite/?url={url}'),
    );

    /**
     * An absolute http(s) address, or an empty string.
     *
     * @param   mixed  $url  The address, possibly HTML-escaped or relative to the site
     *
     * @return  string
     */
    public static function absoluteUrl($url){
        $url    = trim(html_entity_decode((string) $url, ENT_QUOTES, 'UTF-8'));

        if($url === '' || preg_match('/[\x00-\x20<>"\']/', $url)){
            return '';
        }

        if(strpos($url, '//') === 0){
            $url    = Uri::getInstance() -> getScheme() . ':' . $url;
        }elseif(!preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)){
            $url    = $url[0] === '/'
                ? Uri::getInstance() -> toString(array('scheme', 'host', 'port')) . $url
                : Uri::root() . $url;
        }

        return preg_match('#^https?://[^/]#i', $url) ? $url : '';
    }

    /**
     * The share links to show.
     *
     * @param   object  $params  The options (Registry)
     * @param   string  $url     The address of the article
     * @param   string  $title   The title of the article
     * @param   string  $image   The address of an image of the article (for Pinterest)
     *
     * @return  array  name => share address
     */
    public static function links($params, $url, $title = '', $image = ''){
        $links  = array();
        $url    = self::absoluteUrl($url);

        if($url === ''){
            return $links;
        }

        $image  = self::absoluteUrl($image);
        $values = array(
            '{url}'     => rawurlencode($url),
            '{title}'   => rawurlencode(trim(html_entity_decode((string) $title, ENT_QUOTES, 'UTF-8'))),
            '{image}'   => $image !== '' ? '&media=' . rawurlencode($image) : '',
        );

        foreach(self::NETWORKS as $name => $network){
            if((int) $params -> get($network[0], 1)){
                $links[$name]   = strtr($network[1], $values);
            }
        }

        return $links;
    }
}
