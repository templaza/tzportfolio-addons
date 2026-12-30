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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

/**
 * The songs of the Music add-on.
 *
 * A song is a row in #__tz_portfolio_addon_data with the element "song" and the value
 * {"title","alias","thumbnail","description","lyrics","file_names" (paths joined by |),"contentid" (article ids joined by ,)}.
 * An article with songs is an album.
 */
class MusicHelper
{
    const ELEMENT           = 'song';
    const DEFAULT_FOLDER    = 'media/tz_portfolio/music';
    /** The folder of TZ Portfolio Plus: its files are played, and never changed or removed */
    const LEGACY_FOLDER     = 'media/tz_portfolio_plus/music';
    const DEFAULT_TYPES     = 'mp3,m4a,ogg,mp4,m4v,webm,ogv';
    /** The files a browser can play, with the type sent to the browser */
    const AUDIO             = array('mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'ogg' => 'audio/ogg',
        'oga' => 'audio/ogg', 'opus' => 'audio/ogg', 'wav' => 'audio/wav', 'flac' => 'audio/flac');
    const VIDEO             = array('mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm', 'ogv' => 'video/ogg');
    const IMAGES            = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'avif');
    const ORDERS            = array('rdate', 'date', 'alpha', 'ralpha', 'order');

    /** @var object[]|null The songs read in this request */
    protected static $rows  = null;

    /**
     * The add-on.
     *
     * @return  object|null
     */
    public static function addon(){
        $addon  = AddonHelper::getPlugin('content', 'music');

        return is_object($addon) && !empty($addon -> id) ? $addon : null;
    }

    /**
     * The options of the add-on.
     *
     * @return  Registry
     */
    public static function params(){
        $addon  = self::addon();

        if($addon && isset($addon -> params)){
            return $addon -> params instanceof Registry ? clone $addon -> params : new Registry($addon -> params);
        }

        return new Registry();
    }

    /**
     * The options of the add-on with other options on top (menu or module, then the article).
     *
     * @param   mixed  ...$layers  Registry objects or JSON strings; other values are skipped
     *
     * @return  Registry
     */
    public static function options(...$layers){
        $options    = self::params();

        foreach($layers as $layer){
            if(is_string($layer) && $layer !== ''){
                $layer  = new Registry($layer);
            }
            if($layer instanceof Registry){
                $options -> merge($layer);
            }
        }

        return $options;
    }

    /**
     * The file extensions that may be uploaded: those of the option that a browser can play.
     *
     * @param   mixed  $option  The value of the option (comma separated)
     *
     * @return  string[]  Lower case
     */
    public static function types($option){
        $option = is_string($option) && trim($option) !== '' ? $option : self::DEFAULT_TYPES;
        $types  = array();

        foreach(explode(',', strtolower($option)) as $type){
            $type   = trim($type, " \t\n\r.");

            if(isset(self::AUDIO[$type]) || isset(self::VIDEO[$type])){
                $types[$type]   = $type;
            }
        }

        return array_values($types);
    }

    /**
     * The largest upload in bytes. Zero is no limit.
     *
     * @param   mixed  $option  The value of the option (megabytes)
     *
     * @return  integer
     */
    public static function maxBytes($option){
        $size   = is_numeric($option) ? (float) $option : 10;

        return $size > 0 ? (int) round($size * 1024 * 1024) : 0;
    }

    /**
     * The extension of a file name, lower case.
     *
     * @return  string
     */
    public static function extension($name){
        return strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
    }

    /**
     * The type of a file sent to the browser, or an empty string when the file cannot be played.
     *
     * @return  string
     */
    public static function mime($name){
        $ext    = self::extension($name);

        return self::AUDIO[$ext] ?? (self::VIDEO[$ext] ?? '');
    }

    /**
     * Whether a file is a video.
     *
     * @return  boolean
     */
    public static function isVideo($name){
        return isset(self::VIDEO[self::extension($name)]);
    }

    /**
     * The path of a stored file, relative to the site. Only a media file in the folder of the
     * add-on (or in the folder of TZ Portfolio Plus) is accepted.
     *
     * @param   mixed  $path  The stored path
     *
     * @return  string  The path with forward slashes, or an empty string
     */
    public static function path($path){
        if(!is_string($path)){
            return '';
        }

        $path   = ltrim(str_replace('\\', '/', trim($path)), '/');

        if(!preg_match('#^(' . preg_quote(self::DEFAULT_FOLDER, '#') . '|' . preg_quote(self::LEGACY_FOLDER, '#')
                . ')/[A-Za-z0-9_-][A-Za-z0-9._-]*$#D', $path) || strpos($path, '..') !== false){
            return '';
        }

        return self::mime($path) !== '' ? $path : '';
    }

    /**
     * Whether a stored file may be removed: only the files of the folder of this add-on.
     *
     * @return  boolean
     */
    public static function removable($path){
        $path   = self::path($path);

        return $path !== '' && strpos($path, self::DEFAULT_FOLDER . '/') === 0;
    }

    /**
     * The stored files of a song.
     *
     * @param   mixed  $value  Paths joined by | or an array of paths
     *
     * @return  string[]
     */
    public static function files($value){
        if(is_string($value)){
            $value  = explode('|', $value);
        }

        $files  = array();

        foreach(is_array($value) ? $value : array() as $path){
            $path   = self::path($path);

            if($path !== ''){
                $files[$path]   = $path;
            }
        }

        return array_values($files);
    }

    /**
     * A list of ids.
     *
     * @param   mixed  $value  Ids joined by commas or an array of ids
     *
     * @return  integer[]  Positive, each id once
     */
    public static function ids($value){
        if(is_scalar($value)){
            $value  = explode(',', (string) $value);
        }

        $ids    = array();

        foreach(is_array($value) ? $value : array() as $id){
            if(is_scalar($id) && preg_match('/^\s*\d{1,10}\s*$/D', (string) $id) && (int) $id > 0){
                $ids[(int) $id] = (int) $id;
            }
        }

        return array_values($ids);
    }

    /**
     * An address: http, https, mailto, tel, an address of this site or an anchor.
     *
     * @return  string
     */
    public static function url($value){
        $value  = is_scalar($value) ? trim(html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8')) : '';

        if($value === '' || preg_match('/[\x00-\x20<>"\'`\\\\]/', $value)){
            return '';
        }

        if(preg_match('#^([a-z][a-z0-9+.\-]*):#i', $value, $match)){
            return in_array(strtolower($match[1]), array('http', 'https', 'mailto', 'tel'), true) ? $value : '';
        }

        // No protocol-relative address and no encoded colon before the first slash
        if(strpos($value, '//') === 0 || preg_match('#^[^/?\#]*(?:%3a|&\#)#i', $value)){
            return '';
        }

        return $value;
    }

    /**
     * The value of the image field: the address of an image, with the part Joomla adds for its media manager.
     *
     * @return  string
     */
    public static function image($value){
        $value  = is_scalar($value) ? trim((string) $value) : '';
        $parts  = explode('#', $value, 2);
        $path   = self::url($parts[0]);

        if($path === '' || strpos($path, '..') !== false
            || !in_array(strtolower(pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION)), self::IMAGES, true)){
            return '';
        }

        if(isset($parts[1]) && preg_match('#^joomlaImage://[A-Za-z0-9_\-/.%?=&]+$#D', $parts[1])){
            $path  .= '#' . $parts[1];
        }

        return $path;
    }

    /**
     * The address of an image for the browser.
     *
     * @param   string  $image  A value of image()
     *
     * @return  string
     */
    public static function imageUrl($image){
        $src    = explode('#', (string) $image, 2)[0];

        if($src === '' || preg_match('#^https?://#i', $src)){
            return $src;
        }

        return Uri::root(true) . '/' . ltrim($src, '/');
    }

    /**
     * The description of a song: no script, style, embedded document, form or event attribute.
     *
     * @return  string
     */
    public static function description($value){
        $filter = InputFilter::getInstance(
            array('p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'small', 'sub', 'sup', 'mark', 'blockquote',
                'pre', 'code', 'ul', 'ol', 'li', 'a', 'h3', 'h4', 'h5', 'h6', 'hr'),
            array('href', 'title', 'class', 'target', 'rel'),
            0, 0, 1
        );

        return trim((string) $filter -> clean(is_scalar($value) ? (string) $value : '', 'html'));
    }

    /**
     * The values of a song, cleaned.
     *
     * @param   mixed  $value  The value of the row (JSON, object or array)
     *
     * @return  object  title, alias, thumbnail, description, lyrics, file_names (array), contentid (array)
     */
    public static function value($value){
        if(is_string($value)){
            $value  = json_decode($value);
        }

        $value  = is_array($value) ? (object) $value : (is_object($value) ? $value : new \stdClass());
        $text   = static function($key) use ($value){
            return isset($value -> $key) && is_scalar($value -> $key) ? trim(strip_tags((string) $value -> $key)) : '';
        };
        $alias  = strtolower(trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $text('alias')), '-'));

        return (object) array(
            'title'         => $text('title'),
            'alias'         => substr($alias, 0, 100),
            'thumbnail'     => self::image($value -> thumbnail ?? ''),
            'description'   => self::description($value -> description ?? ''),
            'lyrics'        => LyricsHelper::clean($value -> lyrics ?? ''),
            'file_names'    => self::files($value -> file_names ?? array()),
            'contentid'     => self::ids($value -> contentid ?? array()),
        );
    }

    /**
     * The values of a song as they are stored (the format of TZ Portfolio Plus).
     *
     * @param   object  $value  A value of value()
     *
     * @return  string  JSON
     */
    public static function encode($value){
        $value  = self::value($value);

        return json_encode(array(
            'title'         => $value -> title,
            'alias'         => $value -> alias,
            'thumbnail'     => $value -> thumbnail,
            'description'   => $value -> description,
            'lyrics'        => $value -> lyrics,
            'file_names'    => implode('|', $value -> file_names),
            'contentid'     => implode(',', $value -> contentid),
        ));
    }

    /**
     * Every song of the add-on.
     *
     * @return  object[]  id, published, ordering, value
     */
    public static function rows(){
        if(self::$rows !== null){
            return self::$rows;
        }

        self::$rows = array();
        $addon      = self::addon();

        if(!$addon){
            return self::$rows;
        }

        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $addonId    = (int) $addon -> id;
        $element    = self::ELEMENT;
        $query      = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'published', 'ordering', 'value')))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = :element')
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':element', $element);

        foreach((array) $db -> setQuery($query) -> loadObjectList() as $row){
            $row -> id          = (int) $row -> id;
            $row -> published   = (int) $row -> published;
            $row -> ordering    = (int) $row -> ordering;
            $row -> value       = self::value($row -> value);
            self::$rows[]       = $row;
        }

        return self::$rows;
    }

    /**
     * Forgets the songs read in this request (after a change).
     *
     * @return  void
     */
    public static function reset(){
        self::$rows = null;
    }

    /**
     * Puts songs in the order of the option.
     *
     * @param   object[]  $items  The songs (id, ordering, value)
     * @param   string    $order  rdate, date, alpha, ralpha or order
     *
     * @return  object[]
     */
    public static function sort(array $items, $order){
        usort($items, static function($a, $b) use ($order){
            switch($order){
                case 'date':
                    return $a -> id <=> $b -> id;
                case 'alpha':
                    return strcasecmp($a -> value -> title, $b -> value -> title) ?: ($a -> id <=> $b -> id);
                case 'ralpha':
                    return strcasecmp($b -> value -> title, $a -> value -> title) ?: ($a -> id <=> $b -> id);
                case 'order':
                    return ($a -> ordering <=> $b -> ordering) ?: ($a -> id <=> $b -> id);
                default:
                    return $b -> id <=> $a -> id;
            }
        });

        return $items;
    }

    /**
     * The songs of an article.
     *
     * @param   integer  $articleId  The id of the article
     * @param   string   $order      rdate, date, alpha, ralpha or order
     * @param   boolean  $playable   Only published songs with a file
     *
     * @return  object[]
     */
    public static function songs($articleId, $order = 'rdate', $playable = true){
        $articleId  = (int) $articleId;
        $songs      = array();

        if($articleId < 1){
            return $songs;
        }

        foreach(self::rows() as $row){
            if(!in_array($articleId, $row -> value -> contentid, true)){
                continue;
            }
            if($playable && ($row -> published !== 1 || !$row -> value -> file_names)){
                continue;
            }
            $songs[]    = $row;
        }

        return self::sort($songs, in_array($order, self::ORDERS, true) ? $order : 'rdate');
    }

    /**
     * The songs of a songbook: published, with a file and with words.
     *
     * @param   integer[]  $categories  Only songs of albums in these categories; empty: every song
     * @param   string     $order       rdate, date, alpha, ralpha or order
     *
     * @return  object[]
     */
    public static function songbook(array $categories = array(), $order = 'alpha'){
        $categories = self::ids($categories);
        $albums     = null;
        $songs      = array();

        if($categories){
            $db     = Factory::getContainer() -> get(DatabaseInterface::class);
            $query  = $db -> getQuery(true)
                -> select('DISTINCT ' . $db -> quoteName('m.contentid'))
                -> from($db -> quoteName('#__tz_portfolio_content_category_map', 'm'))
                -> join('INNER', $db -> quoteName('#__tz_portfolio_categories', 'c'), $db -> quoteName('c.id') . ' = ' . $db -> quoteName('m.catid'))
                -> join('INNER', $db -> quoteName('#__tz_portfolio_categories', 'p'), $db -> quoteName('c.lft') . ' >= ' . $db -> quoteName('p.lft')
                    . ' AND ' . $db -> quoteName('c.rgt') . ' <= ' . $db -> quoteName('p.rgt'))
                -> whereIn($db -> quoteName('p.id'), $categories);
            $albums = self::ids($db -> setQuery($query) -> loadColumn());
        }

        foreach(self::rows() as $row){
            if($row -> published === 1 && $row -> value -> file_names && $row -> value -> lyrics !== ''
                && ($albums === null || array_intersect($albums, $row -> value -> contentid))){
                $songs[]    = $row;
            }
        }

        // A song that belongs to albums is shown to those who may open one of them
        $open   = self::openAlbums(array_merge(array(), ...array_map(static function($row){
            return $row -> value -> contentid;
        }, $songs)));
        $songs  = array_values(array_filter($songs, static function($row) use ($open){
            return !$row -> value -> contentid || array_intersect($open, $row -> value -> contentid);
        }));

        return self::sort($songs, in_array($order, self::ORDERS, true) ? $order : 'alpha');
    }

    /**
     * Those of the articles that the visitor may open now.
     *
     * @param   integer[]  $ids  Article ids
     *
     * @return  integer[]
     */
    protected static function openAlbums(array $ids){
        if(!$ids = self::ids($ids)){
            return array();
        }

        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $levels = Factory::getApplication() -> getIdentity() -> getAuthorisedViewLevels();
        $now    = Factory::getDate() -> toSql();
        $query  = $db -> getQuery(true)
            -> select('DISTINCT ' . $db -> quoteName('a.id'))
            -> from($db -> quoteName('#__tz_portfolio_content', 'a'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_content_category_map', 'm'), $db -> quoteName('m.contentid') . ' = ' . $db -> quoteName('a.id'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_categories', 'c'), $db -> quoteName('c.id') . ' = ' . $db -> quoteName('m.catid'))
            -> where($db -> quoteName('a.state') . ' = 1')
            -> where($db -> quoteName('c.published') . ' = 1')
            -> where('(' . $db -> quoteName('a.publish_up') . ' IS NULL OR ' . $db -> quoteName('a.publish_up') . ' <= :up)')
            -> where('(' . $db -> quoteName('a.publish_down') . ' IS NULL OR ' . $db -> quoteName('a.publish_down') . ' = ' . $db -> quote($db -> getNullDate())
                . ' OR ' . $db -> quoteName('a.publish_down') . ' >= :down)')
            -> bind(':up', $now)
            -> bind(':down', $now)
            -> whereIn($db -> quoteName('a.id'), $ids)
            -> whereIn($db -> quoteName('a.access'), $levels)
            -> whereIn($db -> quoteName('c.access'), $levels);

        return self::ids($db -> setQuery($query) -> loadColumn());
    }

    /**
     * The options for the words of the songs.
     *
     * @param   Registry  $options  The options of the page
     *
     * @return  array  For LyricsHelper::render()
     */
    public static function lyricsOptions($options){
        return array(
            'singers'   => LyricsHelper::singers($options -> get('music_singers', '')),
            'chords'    => (int) $options -> get('music_show_chords', 1),
            'chants'    => (int) $options -> get('music_show_chants', 2),
            'parts'     => (int) $options -> get('music_show_parts', 1),
            'shapes'    => (string) $options -> get('music_chord_shapes', 'guitar'),
        );
    }

    /**
     * The files of a song for the player.
     *
     * @param   string[]  $files  The stored paths
     *
     * @return  array[]  src, type; the video files first
     */
    public static function sources(array $files){
        $sources    = array();

        foreach(self::files($files) as $path){
            $source = array('src' => Uri::root(true) . '/' . $path, 'type' => self::mime($path));

            if(self::isVideo($path)){
                array_unshift($sources, $source);
            }else{
                $sources[]  = $source;
            }
        }

        return $sources;
    }

    /**
     * The songs of an article as tracks of the player.
     *
     * @param   object[]  $songs  The songs
     *
     * @return  array[]  title, alias, description, lyrics, poster, video, sources
     */
    public static function tracks(array $songs){
        $tracks = array();

        foreach($songs as $song){
            $sources    = self::sources($song -> value -> file_names);

            if(!$sources){
                continue;
            }

            $video  = false;

            foreach($song -> value -> file_names as $path){
                $video  = $video || self::isVideo($path);
            }

            $tracks[]   = array(
                'title'         => $song -> value -> title,
                'alias'         => $song -> value -> alias,
                'description'   => $song -> value -> description,
                'lyrics'        => $song -> value -> lyrics,
                'poster'        => self::imageUrl($song -> value -> thumbnail),
                'video'         => $video,
                'sources'       => $sources,
            );
        }

        return $tracks;
    }

    /**
     * The volume of the option: a number from 0 to 1.
     *
     * @return  float
     */
    public static function volume($option){
        $volume = is_numeric($option) ? (float) $option : 0.8;

        return max(0.0, min(1.0, $volume));
    }

    /**
     * The custom links of an article (the option "Custom Link").
     *
     * @param   mixed  $value  A list of {"title","link"}, each as JSON, array or object
     *
     * @return  array[]  title, link
     */
    public static function links($value){
        $links  = array();

        if(is_object($value)){
            $value  = get_object_vars($value);
        }

        foreach(is_array($value) ? $value : array() as $link){
            if(is_string($link)){
                $link   = json_decode($link, true);
            }elseif(is_object($link)){
                $link   = get_object_vars($link);
            }

            if(!is_array($link)){
                continue;
            }

            $title  = is_scalar($link['title'] ?? null) ? trim(strip_tags((string) $link['title'])) : '';
            $url    = self::url($link['link'] ?? '');

            if($title !== '' && $url !== ''){
                $links[]    = array('title' => $title, 'link' => $url);
            }
        }

        return $links;
    }

    /**
     * Stores the value of a song.
     *
     * @param   integer  $id     The id of the row
     * @param   object   $value  A value of value()
     *
     * @return  void
     */
    protected static function store($id, $value){
        $addon  = self::addon();

        if(!$addon){
            return;
        }

        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $id         = (int) $id;
        $addonId    = (int) $addon -> id;
        $element    = self::ELEMENT;
        $json       = self::encode($value);
        $query      = $db -> getQuery(true)
            -> update($db -> quoteName('#__tz_portfolio_addon_data'))
            -> set($db -> quoteName('value') . ' = :value')
            -> where($db -> quoteName('id') . ' = :id')
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = :element')
            -> bind(':value', $json)
            -> bind(':id', $id, ParameterType::INTEGER)
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':element', $element);

        $db -> setQuery($query) -> execute();
    }

    /**
     * Makes the given songs the songs of an article: the article is added to these songs and
     * taken from the other songs.
     *
     * @param   integer    $articleId  The id of the article
     * @param   integer[]  $songIds    The ids of its songs
     *
     * @return  integer  The number of songs changed
     */
    public static function assign($articleId, array $songIds){
        $articleId  = (int) $articleId;
        $songIds    = self::ids($songIds);
        $changed    = 0;

        if($articleId < 1){
            return $changed;
        }

        foreach(self::rows() as $row){
            $has    = in_array($articleId, $row -> value -> contentid, true);
            $wanted = in_array($row -> id, $songIds, true);

            if($has === $wanted){
                continue;
            }

            $value  = clone $row -> value;
            $value -> contentid = $wanted
                ? array_merge($value -> contentid, array($articleId))
                : array_values(array_diff($value -> contentid, array($articleId)));

            self::store($row -> id, $value);
            $changed++;
        }

        if($changed){
            self::reset();
        }

        return $changed;
    }
}
