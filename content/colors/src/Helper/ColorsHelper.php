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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Colors\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

/**
 * Makes, keeps and reads the color palette of an article.
 *
 * The palette is kept as before: one row in #__tz_portfolio_addon_data with the element "colors"
 * and the value {"pallete":"<int>,<int>,…"} (24-bit RGB numbers).
 */
class ColorsHelper
{
    const ELEMENT       = 'colors';

    /** The longest side of the copy of the image that is read, in pixels */
    const SAMPLE_SIZE   = 120;

    /** Larger images are not opened, to stay inside the memory limit */
    const MAX_PIXELS    = 40000000;

    const EXTENSIONS    = array('jpg', 'jpeg', 'png', 'gif', 'webp');

    protected static $palettes  = array();

    /**
     * The options of the add-on with the options of the item (or the module) on top.
     *
     * @param   mixed  $addonParams  The options of the add-on
     * @param   mixed  $params       The options of the item or the module
     *
     * @return  Registry
     */
    public static function options($addonParams, $params){
        $options    = $addonParams instanceof Registry ? clone $addonParams : new Registry($addonParams);

        if($params instanceof Registry){
            $options -> merge($params);
        }

        return $options;
    }

    /**
     * The options of the add-on.
     *
     * @return  Registry
     */
    public static function addonParams(){
        $addon  = AddonHelper::getPlugin('content', 'colors');

        if($addon && isset($addon -> params)){
            return $addon -> params instanceof Registry ? $addon -> params : new Registry($addon -> params);
        }

        return new Registry();
    }

    /**
     * The number of colors of a palette: 1 to 16.
     *
     * @param   mixed  $params  The options of the add-on
     *
     * @return  integer
     */
    public static function limit($params){
        $limit  = $params instanceof Registry ? (int) $params -> get('colorlimit', 8) : 8;

        return max(1, min(16, $limit ?: 8));
    }

    /**
     * The file of the image of an article: the original size of the image, the first image
     * of a gallery or the thumbnail of a video.
     *
     * @param   string  $type   The media type of the article
     * @param   mixed   $media  The media of the article (object, array or JSON)
     * @param   string  $root   The folder of the site
     *
     * @return  string  The path of the file, or an empty string
     */
    public static function imageFile($type, $media, $root = JPATH_ROOT){
        if(is_string($media)){
            $media  = json_decode($media);
        }elseif(is_array($media)){
            $media  = json_decode(json_encode($media));
        }

        if(!is_object($media)){
            return '';
        }

        $candidates = array();
        $types      = array_unique(array_filter(array((string) $type, 'image', 'image_gallery', 'video')));

        foreach($types as $name){
            if($name == 'none' || !isset($media -> $name) || !is_object($media -> $name)){
                continue;
            }

            $item   = $media -> $name;

            foreach(array('url', 'thumbnail') as $key){
                if(!isset($item -> $key)){
                    continue;
                }

                $value  = $item -> $key;

                if(is_array($value) || is_object($value)){
                    $value  = (array) $value;
                    $value  = reset($value);
                }

                if(is_string($value) && trim($value) !== ''){
                    $candidates[]   = trim($value);
                }
            }

            if($candidates){
                break;
            }
        }

        $root   = realpath($root);

        if($root === false){
            return '';
        }

        foreach($candidates as $url){
            if(preg_match('#^[a-z][a-z0-9+.-]*:|^//|[\x00-\x1f]#i', $url)){
                continue;
            }

            $ext    = strtolower(pathinfo($url, PATHINFO_EXTENSION));

            if(!in_array($ext, self::EXTENSIONS, true)){
                continue;
            }

            $url        = ltrim(str_replace('\\', '/', $url), '/');
            $original   = substr($url, 0, -strlen($ext) - 1) . '_o.' . pathinfo($url, PATHINFO_EXTENSION);

            // The original size first, then the file as named; images moved from TZ Portfolio Plus too
            foreach(array($original, $url) as $path){
                foreach(array($path, str_replace('tz_portfolio_plus', 'com_tz_portfolio', $path)) as $try){
                    $file   = realpath($root . '/' . $try);

                    if($file !== false && is_file($file) && strpos($file, $root . DIRECTORY_SEPARATOR) === 0){
                        return $file;
                    }
                }
            }
        }

        return '';
    }

    /**
     * The most representative colors of an image.
     *
     * @param   string   $file   The path of the image
     * @param   integer  $limit  The number of colors
     *
     * @return  integer[]  24-bit RGB numbers, the strongest color first
     */
    public static function extract($file, $limit = 8){
        $limit  = max(1, min(16, (int) $limit));

        if(!function_exists('imagecreatefromstring') || !is_file($file) || !is_readable($file)){
            return array();
        }

        $size   = @getimagesize($file);

        if(!$size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_PIXELS){
            return array();
        }

        $data   = @file_get_contents($file);
        $source = $data !== false ? @imagecreatefromstring($data) : false;
        unset($data);

        if(!$source){
            return array();
        }

        $width  = imagesx($source);
        $height = imagesy($source);
        $scale  = min(1, self::SAMPLE_SIZE / max($width, $height));
        $w      = max(1, (int) round($width * $scale));
        $h      = max(1, (int) round($height * $scale));
        $image  = imagecreatetruecolor($w, $h);

        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $w, $h, $width, $height);

        // Close colors are counted together: 32 steps for each of red, green and blue
        $buckets    = array();

        for($x = 0; $x < $w; $x++){
            for($y = 0; $y < $h; $y++){
                $color  = imagecolorat($image, $x, $y);

                // Mostly transparent pixels do not count
                if((($color >> 24) & 0x7F) >= 64){
                    continue;
                }

                $r      = ($color >> 16) & 0xFF;
                $g      = ($color >> 8) & 0xFF;
                $b      = $color & 0xFF;
                $key    = (($r >> 3) << 10) | (($g >> 3) << 5) | ($b >> 3);

                if(isset($buckets[$key])){
                    $buckets[$key][0]++;
                    $buckets[$key][1]  += $r;
                    $buckets[$key][2]  += $g;
                    $buckets[$key][3]  += $b;
                }else{
                    $buckets[$key]  = array(1, $r, $g, $b);
                }
            }
        }

        if(!$buckets){
            return array();
        }

        return self::pick($buckets, $limit);
    }

    /**
     * Chooses the colors: frequent, saturated colors first, and no two colors that look alike.
     *
     * @param   array    $buckets  Lists of count, sum of red, sum of green, sum of blue
     * @param   integer  $limit    The number of colors
     *
     * @return  integer[]
     */
    public static function pick(array $buckets, $limit){
        $colors = array();

        foreach($buckets as $bucket){
            $rgb    = array((int) round($bucket[1] / $bucket[0]), (int) round($bucket[2] / $bucket[0]),
                (int) round($bucket[3] / $bucket[0]));
            $lab    = self::lab($rgb[0], $rgb[1], $rgb[2]);
            $chroma = sqrt($lab[1] * $lab[1] + $lab[2] * $lab[2]);

            $colors[]   = array(
                'int'   => ($rgb[0] << 16) | ($rgb[1] << 8) | $rgb[2],
                'lab'   => $lab,
                'score' => ($chroma ?: 1) * (1 - $lab[0] / 200) * sqrt($bucket[0]),
            );
        }

        usort($colors, static function($a, $b){
            return ($b['score'] <=> $a['score']) ?: ($a['int'] <=> $b['int']);
        });

        // Only the strongest candidates are compared with each other
        $colors     = array_slice($colors, 0, 400);
        $chosen     = array();
        $distance   = max(8, 100 / $limit);

        while(count($chosen) < $limit && $distance >= 1){
            foreach($colors as $key => $color){
                if(count($chosen) >= $limit){
                    break;
                }

                foreach($chosen as $other){
                    $d  = sqrt(pow($color['lab'][0] - $other['lab'][0], 2) + pow($color['lab'][1] - $other['lab'][1], 2)
                        + pow($color['lab'][2] - $other['lab'][2], 2));

                    if($d < $distance){
                        continue 2;
                    }
                }

                $chosen[]   = $color;
                unset($colors[$key]);
            }

            $distance  /= 2;
        }

        return array_map(static function($color){
            return $color['int'];
        }, $chosen);
    }

    /**
     * A color in CIE L*a*b* (D65).
     *
     * @return  float[]  L, a, b
     */
    public static function lab($r, $g, $b){
        $channels   = array();

        foreach(array($r, $g, $b) as $value){
            $value      = $value / 255;
            $channels[] = $value > 0.04045 ? pow(($value + 0.055) / 1.055, 2.4) : $value / 12.92;
        }

        $xyz    = array(
            ($channels[0] * 0.4124564 + $channels[1] * 0.3575761 + $channels[2] * 0.1804375) / 0.95047,
            ($channels[0] * 0.2126729 + $channels[1] * 0.7151522 + $channels[2] * 0.0721750),
            ($channels[0] * 0.0193339 + $channels[1] * 0.1191920 + $channels[2] * 0.9503041) / 1.08883,
        );

        foreach($xyz as $key => $value){
            $xyz[$key]  = $value > 0.008856 ? pow($value, 1 / 3) : 7.787 * $value + 16 / 116;
        }

        return array(116 * $xyz[1] - 16, 500 * ($xyz[0] - $xyz[1]), 200 * ($xyz[1] - $xyz[2]));
    }

    /**
     * The list of colors of a saved value.
     *
     * @param   mixed  $value  The value of the row (JSON)
     *
     * @return  integer[]
     */
    public static function decode($value){
        $data   = is_string($value) ? json_decode($value) : $value;
        $list   = is_object($data) && isset($data -> pallete) && is_scalar($data -> pallete)
            ? explode(',', (string) $data -> pallete) : array();
        $colors = array();

        foreach($list as $color){
            $color  = trim($color);

            if($color !== '' && ctype_digit($color) && (int) $color <= 0xFFFFFF){
                $colors[]   = (int) $color;
            }
        }

        return array_slice($colors, 0, 16);
    }

    /**
     * A color as #RRGGBB.
     *
     * @param   integer  $color  The 24-bit RGB number
     *
     * @return  string
     */
    public static function hex($color){
        return sprintf('#%06X', ((int) $color) & 0xFFFFFF);
    }

    /**
     * The palette of an article.
     *
     * @param   integer  $articleId  The id of the article
     *
     * @return  integer[]
     */
    public static function palette($articleId){
        $articleId  = (int) $articleId;

        if($articleId < 1){
            return array();
        }

        if(!array_key_exists($articleId, self::$palettes)){
            $db         = Factory::getContainer() -> get(DatabaseInterface::class);
            $element    = self::ELEMENT;
            $folder     = 'content';
            $name       = 'colors';
            $query      = $db -> getQuery(true)
                -> select($db -> quoteName('ad.value'))
                -> from($db -> quoteName('#__tz_portfolio_addon_data', 'ad'))
                -> join('INNER', $db -> quoteName('#__tz_portfolio_extensions', 'e'), 'e.id = ad.extension_id')
                -> where('e.folder = :folder')
                -> where('e.element = :name')
                -> where('ad.element = :element')
                -> where('ad.content_id = :id')
                -> order('ad.id DESC')
                -> bind(':folder', $folder)
                -> bind(':name', $name)
                -> bind(':element', $element)
                -> bind(':id', $articleId, ParameterType::INTEGER);

            self::$palettes[$articleId] = self::decode($db -> setQuery($query, 0, 1) -> loadResult());
        }

        return self::$palettes[$articleId];
    }

    /**
     * Saves the palette of an article. An empty list removes it.
     *
     * @param   integer    $articleId  The id of the article
     * @param   integer[]  $colors     The colors
     *
     * @return  void
     */
    public static function save($articleId, array $colors){
        $articleId  = (int) $articleId;
        $addon      = AddonHelper::getPlugin('content', 'colors');
        $addonId    = $addon && isset($addon -> id) ? (int) $addon -> id : 0;

        if($articleId < 1 || $addonId < 1){
            return;
        }

        $colors = self::decode((object) array('pallete' => implode(',', array_map('intval', $colors))));

        if($colors === self::palette($articleId)){
            return;
        }

        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $element    = self::ELEMENT;
        $query      = $db -> getQuery(true)
            -> delete($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = :element')
            -> where($db -> quoteName('content_id') . ' = :id')
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':element', $element)
            -> bind(':id', $articleId, ParameterType::INTEGER);

        $db -> setQuery($query) -> execute();

        if($colors){
            $row    = (object) array(
                'extension_id'  => $addonId,
                'element'       => self::ELEMENT,
                'value'         => json_encode(array('pallete' => implode(',', $colors))),
                'content_id'    => $articleId,
                'published'     => 1,
            );

            $db -> insertObject('#__tz_portfolio_addon_data', $row);
        }

        self::$palettes[$articleId] = $colors;
    }

    /**
     * The palette as an Adobe Color Swatch file (.aco, versions 1 and 2).
     *
     * @param   integer[]  $colors  The colors
     *
     * @return  string  The bytes of the file
     */
    public static function aco(array $colors){
        $colors = array_values($colors);
        $count  = count($colors);
        $rows   = array();

        foreach($colors as $color){
            // RGB color space, each channel as 16 bits
            $rows[] = pack('n5', 0, (($color >> 16) & 0xFF) * 257, (($color >> 8) & 0xFF) * 257, ($color & 0xFF) * 257, 0);
        }

        $out    = pack('n2', 1, $count) . implode('', $rows) . pack('n2', 2, $count);

        foreach($rows as $i => $row){
            $name   = self::hex($colors[$i]);
            $out   .= $row . pack('N', strlen($name) + 1);

            foreach(str_split($name) as $char){
                $out   .= pack('n', ord($char));
            }

            $out   .= pack('n', 0);
        }

        return $out;
    }

    /**
     * A safe file name for the swatch file of an article.
     *
     * @param   object  $item  The article
     *
     * @return  string
     */
    public static function fileName($item){
        $name   = is_object($item) && !empty($item -> alias) ? (string) $item -> alias : '';
        $name   = trim(preg_replace('/[^a-z0-9_-]+/i', '-', $name), '-');

        if($name === ''){
            $name   = 'palette-' . (is_object($item) && !empty($item -> id) ? (int) $item -> id : 0);
        }

        return substr($name, 0, 80) . '.aco';
    }
}
