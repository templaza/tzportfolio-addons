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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Googlemap\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

/**
 * Cleans the map options: they are typed by editors and end in HTML attributes and script data.
 */
class MapHelper
{
    const DEFAULT_CENTER    = '40.693996,-73.9854848';
    const DEFAULT_HEIGHT    = '450px';

    /**
     * The centre of the map.
     *
     * @param   mixed  $value  "latitude,longitude"
     *
     * @return  array|null  array(latitude, longitude), or null when the value is not a position
     */
    public static function cleanCenter($value){
        if(!preg_match('/^\s*(-?\d{1,3}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', (string) $value, $match)){
            return null;
        }

        $lat    = (float) $match[1];
        $lng    = (float) $match[2];

        return abs($lat) <= 90 && abs($lng) <= 180 ? array($lat, $lng) : null;
    }

    /**
     * A CSS length for the height of the map. A number without unit is taken as pixels.
     *
     * @param   mixed  $value  The height typed
     *
     * @return  string
     */
    public static function cleanHeight($value){
        $value  = strtolower(trim((string) $value));

        if(!preg_match('/^(\d{1,5}(?:\.\d{1,3})?)(px|vh|svh|em|rem|%)?$/', $value, $match) || (float) $match[1] <= 0){
            return self::DEFAULT_HEIGHT;
        }

        return $match[1] . (empty($match[2]) ? 'px' : $match[2]);
    }

    /**
     * A hexadecimal colour, or an empty string.
     *
     * @param   mixed  $value  The colour
     *
     * @return  string
     */
    public static function cleanColor($value){
        $value  = trim((string) $value);

        return preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $value) ? $value : '';
    }

    /**
     * The zoom level, between 0 and 21.
     *
     * @param   mixed  $value  The zoom
     *
     * @return  integer
     */
    public static function cleanZoom($value){
        return is_numeric($value) ? max(0, min(21, (int) $value)) : 10;
    }

    /**
     * The address of the marker image: only an image file of this site.
     *
     * @param   mixed  $value  The value of the media field
     *
     * @return  string  An absolute address, or an empty string
     */
    public static function cleanIcon($value){
        $value  = trim((string) $value);

        if($value === ''){
            return '';
        }

        $value  = ltrim(str_replace('\\', '/', (string) HTMLHelper::cleanImageURL($value) -> url), '/');

        if($value === '' || strpos($value, '..') !== false || preg_match('#^[a-z][a-z0-9+.\-]*:|^/|[\x00-\x20<>"\'?\#]#i', $value)
            || !preg_match('/\.(?:png|jpe?g|gif|webp|svg)$/i', $value)){
            return '';
        }

        return Uri::root() . $value;
    }

    /**
     * The options of the map of an article.
     *
     * @param   object  $params  The options (Registry)
     *
     * @return  array|null  Null when the map is hidden or has no valid position
     */
    public static function config($params){
        if(!(int) $params -> get('show_map', 1)){
            return null;
        }

        $center = self::cleanCenter($params -> get('mapcenter', self::DEFAULT_CENTER));

        if(!$center){
            return null;
        }

        return array(
            'key'       => preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $params -> get('gmap_api_key', '')),
            'lat'       => $center[0],
            'lng'       => $center[1],
            'zoom'      => self::cleanZoom($params -> get('zoom_map', 10)),
            'wheel'     => (bool) (int) $params -> get('scroll_wheel', 0),
            'draggable' => (bool) (int) $params -> get('draggable', 1),
            'color'     => self::cleanColor($params -> get('color', '')),
            'icon'      => self::cleanIcon($params -> get('icon_map', '')),
            'title'     => trim(strip_tags((string) $params -> get('address_title', ''))),
            'height'    => self::cleanHeight($params -> get('height_map', self::DEFAULT_HEIGHT)),
        );
    }

    /**
     * The address of the map that Google serves without an API key (no colour, no own marker).
     *
     * @param   array  $config  The options from config()
     *
     * @return  string
     */
    public static function embedUrl(array $config){
        return 'https://www.google.com/maps?q=' . rawurlencode($config['lat'] . ',' . $config['lng'])
            . '&z=' . (int) $config['zoom'] . '&output=embed';
    }
}
