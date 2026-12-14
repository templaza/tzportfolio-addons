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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Flipbook_gallery\Site\Helper;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Builds the image list and the book of an article's flipbook gallery.
 */
class GalleryHelper
{
    /** Folder of the gallery images, below the site root. */
    public const IMAGE_FOLDER   = 'images/tz_portfolio/flipbook_gallery';
    /** Images uploaded with TZ Portfolio Plus are read from its folder; they are never changed there. */
    public const LEGACY_FOLDER  = 'images/tz_portfolio_plus/flipbook_gallery';
    public const IMAGE_TYPES    = array('bmp', 'gif', 'jpg', 'jpeg', 'png', 'webp');
    
    /**
     * A size is part of a file name: letters, numbers, dash and underscore only. "o" is the original image.
     */
    public static function cleanSize($size){
        $size   = is_scalar($size) ? (string) $size : '';

        return preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $size) ? $size : 'o';
    }

    /**
     * A stored image is a plain image file name: no folder, no hidden file.
     */
    public static function cleanImage($image){
        $image  = is_scalar($image) ? trim((string) $image) : '';

        if($image === '' || !in_array(strtolower(File::getExt($image)), self::IMAGE_TYPES, true)){
            return '';
        }

        return $image[0] !== '.' && preg_match('/^[^\/\\\\:*?"<>|\x00-\x1f]+$/D', $image) ? $image : '';
    }

    /**
     * Path of an image in a given size, relative to the site root.
     */
    public static function path($image, $articleId, $size = 'o'){
        $size   = self::cleanSize($size);
        $file   = $size === 'o' ? $image
            : 'resize/' . File::stripExt($image) . '_' . $size . '.' . File::getExt($image);
        $path   = self::IMAGE_FOLDER . '/' . (int) $articleId . '/' . $file;
        $legacy = self::LEGACY_FOLDER . '/' . (int) $articleId . '/' . $file;

        return !is_file(JPATH_ROOT . '/' . $path) && is_file(JPATH_ROOT . '/' . $legacy) ? $legacy : $path;
    }

    /**
     * The gallery ready for the templates.
     *
     * @return  object|null  images: list of objects with url (original), thumb (chosen size) and title;
     *                       featured: the featured image, or the first one. Null without a usable image.
     */
    public static function prepare($gallery, $articleId, $size = 'o'){
        $gallery    = is_object($gallery) ? $gallery : (is_array($gallery) ? (object) $gallery : null);
        $files      = $gallery && isset($gallery -> data) ? array_values((array) $gallery -> data) : array();
        $titles     = $gallery && isset($gallery -> title) ? array_values((array) $gallery -> title) : array();
        $featured   = $gallery && isset($gallery -> featured) && is_scalar($gallery -> featured) ? (string) $gallery -> featured : '';
        $root       = Uri::root();
        $result     = (object) array('images' => array(), 'featured' => null);

        foreach($files as $i => $file){
            if(($clean = self::cleanImage($file)) === ''){
                continue;
            }

            $thumb  = self::path($clean, $articleId, $size);

            if(!is_file(JPATH_ROOT . '/' . $thumb)){
                // The size may have been added after the image was uploaded
                $thumb  = self::path($clean, $articleId);
            }

            $image  = (object) array(
                'url'   => $root . self::path($clean, $articleId),
                'thumb' => $root . $thumb,
                'title' => isset($titles[$i]) && is_scalar($titles[$i]) ? trim(strip_tags((string) $titles[$i])) : '',
            );

            $result -> images[] = $image;

            if($featured !== '' && $featured === (string) $file){
                $result -> featured = $image;
            }
        }

        if(!count($result -> images)){
            return null;
        }

        if(!$result -> featured){
            $result -> featured = $result -> images[0];
        }

        return $result;
    }

    /**
     * The buttons of the lightbox, from the add-on option.
     */
    public static function lightboxButtons($params){
        $allowed    = array('zoom', 'share', 'slideShow', 'fullScreen', 'download', 'thumbs', 'close');
        $buttons    = $params -> get('flipbook_gallery_lightbox_option', array('zoom', 'slideShow', 'fullScreen', 'thumbs', 'close'));
        $buttons    = is_string($buttons) ? json_decode($buttons, true) : (array) $buttons;

        return array_values(array_intersect($allowed, is_array($buttons) ? $buttons : array()));
    }

    /**
     * Loads the style of the add-on, plus the lightbox when asked.
     */
    public static function useAssets($lightbox = false){
        $root   = TZ_PortfolioUri::root() . '/add-ons/mediatype/flipbook_gallery';
        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();

        if(!$wa -> assetExists('style', 'tzportfolio.mediatype.flipbook_gallery')){
            $wa -> registerStyle('tzportfolio.mediatype.flipbook_gallery', $root . '/css/style.css', array('version' => 'auto'));
        }
        $wa -> useStyle('tzportfolio.mediatype.flipbook_gallery');

        if($lightbox){
            $wa -> useScript('jquery');
            $wa -> useStyle('com_tz_portfolio.fancybox');
            $wa -> useScript('com_tz_portfolio.fancybox');

            if(!$wa -> assetExists('script', 'tzportfolio.mediatype.flipbook_gallery.lightbox')){
                $wa -> registerScript('tzportfolio.mediatype.flipbook_gallery.lightbox', $root . '/js/lightbox.js',
                    array('version' => 'auto'), array('defer' => true), array('jquery', 'com_tz_portfolio.fancybox'));
            }
            $wa -> useScript('tzportfolio.mediatype.flipbook_gallery.lightbox');

            if(!$wa -> assetExists('script', 'tzportfolio.mediatype.flipbook_gallery.book')){
                $wa -> registerScript('tzportfolio.mediatype.flipbook_gallery.book', $root . '/js/flipbook.js',
                    array('version' => 'auto'), array('defer' => true));
            }
            $wa -> useScript('tzportfolio.mediatype.flipbook_gallery.book');
        }
    }

    /**
     * A CSS length for the padding of a page: a number with a unit, or the default.
     */
    public static function cleanLength($value, $default = '0'){
        $value  = is_scalar($value) ? strtolower(trim((string) $value)) : '';

        return preg_match('/^[0-9]{1,4}(\.[0-9]{1,2})?(px|em|rem|vw|vh|%)$/D', $value) ? $value : $default;
    }

    /**
     * The proportions of the open book from an option like "5:3", as a CSS aspect-ratio.
     */
    public static function cleanRatio($value, $default = '5 / 3'){
        $value  = is_scalar($value) ? trim((string) $value) : '';

        if(preg_match('/^([0-9]{1,4}(?:\.[0-9]{1,2})?)\s*:\s*([0-9]{1,4}(?:\.[0-9]{1,2})?)$/D', $value, $match)
            && (float) $match[1] > 0 && (float) $match[2] > 0){
            return $match[1] . ' / ' . $match[2];
        }

        return $default;
    }

    /**
     * The gallery of the article page: a book with one image on each page. js/flipbook.js turns the pages.
     *
     * @param   object  $gallery    Result of prepare()
     * @param   object  $params     The options of the view
     * @param   string  $title      Title of the article: the cover page and the alternative text of images
     */
    public static function renderBook($gallery, $params, $title = ''){
        $esc    = static function($value){
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $width  = is_scalar($params -> get('mt_flipbook_gallery_width', '100%'))
            ? strtolower(trim((string) $params -> get('mt_flipbook_gallery_width', '100%'))) : '';
        $width  = preg_match('/^[0-9]{1,4}(px|%)?$/D', $width) ? (ctype_digit($width) ? $width . 'px' : $width) : '100%';
        $rtl    = strtoupper((string) $params -> get('mt_flipbook_gallery_direction', 'LTR')) === 'RTL';
        $view   = Text::_('PLG_MEDIATYPE_FLIPBOOK_GALLERY_VIEW_IMAGE');
        // The string was written for the old script (" - Page"): only the word is used here
        $word   = trim(Text::_('PLG_MEDIATYPE_FLIPBOOK_GALLERY_PAGE'), " -\t");
        $pages  = array();

        if($params -> get('mt_flipbook_gallery_show_cover_page', 1)){
            $pages[]    = array('label' => $title,
                'html' => '<div class="gallery-start"><h2>' . $esc($title) . '</h2></div>');
        }

        foreach($gallery -> images as $n => $image){
            $caption    = $image -> title;
            $pages[]    = array('label' => $caption !== '' ? $caption : $word . ' ' . ($n + 1),
                'html' => '<div class="gallery-image">'
                    . '<img src="' . $esc($image -> thumb) . '" alt="' . $esc($caption !== '' ? $caption : $title) . '" loading="lazy"/>'
                    . '<a class="gallery-zoom" href="' . $esc($image -> url) . '" data-thumb="' . $esc($image -> thumb) . '"'
                    . ' data-caption="' . $esc($caption) . '" aria-label="' . $esc($view . ($caption !== '' ? ': ' . $caption : '')) . '">'
                    . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor"'
                    . ' stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">'
                    . '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></a></div>');
        }

        $html   = '<div class="tz_portfolio_plus_flipbook_gallery tz-flipbook' . ($rtl ? ' tz-flipbook--rtl' : '') . '" data-tz-flipbook'
            . ' data-lightbox-buttons="' . $esc(json_encode(self::lightboxButtons($params))) . '"'
            . ' style="--tz-flipbook-width:' . $width . ';--tz-flipbook-ratio:' . self::cleanRatio($params -> get('mt_flipbook_gallery_ratio', '5:3'))
            . ';--tz-flipbook-padding:' . self::cleanLength($params -> get('mt_flipbook_gallery_padding', '2vw'), '0') . '">';

        if($params -> get('mt_flipbook_gallery_show_page_selector', 1)){
            $html   .= '<div class="tz-flipbook__menu"><label><span class="visually-hidden">'
                . $esc($word) . '</span>'
                . '<select class="form-select form-select-sm" data-tz-flipbook-select>';
            foreach($pages as $n => $page){
                $html   .= '<option value="' . $n . '">' . ($n + 1) . '. ' . $esc($page['label']) . '</option>';
            }
            $html   .= '</select></label></div>';
        }

        // Without the script the pages are a plain list of images, one below the other
        $html   .= '<div class="tz-flipbook__stage"><div class="tz-flipbook__book" data-tz-flipbook-book>';
        foreach($pages as $n => $page){
            $html   .= '<div class="gallery-listing tz-flipbook__page" data-tz-flipbook-page>' . $page['html']
                . '<span class="tz-flipbook__number" aria-hidden="true">' . ($n + 1) . '</span></div>';
        }
        $html   .= '</div>';

        if($params -> get('mt_flipbook_gallery_show_arrow', 1)){
            $html   .= '<button type="button" class="tz-flipbook__arrow tz-flipbook__arrow--prev" data-tz-flipbook-prev aria-label="'
                . $esc(Text::_('JPREVIOUS')) . '" hidden><span aria-hidden="true">&#8249;</span></button>'
                . '<button type="button" class="tz-flipbook__arrow tz-flipbook__arrow--next" data-tz-flipbook-next aria-label="'
                . $esc(Text::_('JNEXT')) . '" hidden><span aria-hidden="true">&#8250;</span></button>';
        }

        return $html . '</div></div>';
    }

    /**
     * One image linked to the article: the listings, the related articles and the module show the featured image.
     */
    public static function renderFeatured($gallery, $title = '', $link = ''){
        if(!$gallery || !$gallery -> featured){
            return '';
        }

        $esc    = static function($value){
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', false);
        };
        $img    = '<img src="' . $esc($gallery -> featured -> thumb) . '" alt="' . $esc($title) . '" loading="lazy" itemprop="thumbnailUrl"/>';

        return '<div class="tz_portfolio_plus_flipbook_gallery">'
            . ($link !== '' ? '<a href="' . $esc($link) . '">' . $img . '</a>' : $img) . '</div>';
    }
}
