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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Grid_gallery\Site\Helper;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Builds the image list and the grid of an article's grid gallery.
 */
class GalleryHelper
{
    /** Folder of the gallery images, below the site root. */
    public const IMAGE_FOLDER   = 'images/tz_portfolio/grid_gallery';
    /** Images uploaded with TZ Portfolio Plus are read from its folder; they are never changed there. */
    public const LEGACY_FOLDER  = 'images/tz_portfolio_plus/grid_gallery';
    public const IMAGE_TYPES    = array('bmp', 'gif', 'jpg', 'jpeg', 'png', 'webp');
    public const LAYOUTS        = array('grid', 'masonry', 'horizontal_masonry');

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
        $buttons    = $params -> get('grid_gallery_lightbox_option', array('zoom', 'slideShow', 'fullScreen', 'thumbs', 'close'));
        $buttons    = is_string($buttons) ? json_decode($buttons, true) : (array) $buttons;

        return array_values(array_intersect($allowed, is_array($buttons) ? $buttons : array()));
    }

    /**
     * Loads the style of the add-on, plus the lightbox when asked.
     */
    public static function useAssets($lightbox = false){
        $root   = TZ_PortfolioUri::root() . '/add-ons/mediatype/grid_gallery';
        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();

        if(!$wa -> assetExists('style', 'tzportfolio.mediatype.grid_gallery')){
            $wa -> registerStyle('tzportfolio.mediatype.grid_gallery', $root . '/css/style.css', array('version' => 'auto'));
        }
        $wa -> useStyle('tzportfolio.mediatype.grid_gallery');

        if($lightbox){
            $wa -> useScript('jquery');
            $wa -> useStyle('com_tz_portfolio.fancybox');
            $wa -> useScript('com_tz_portfolio.fancybox');

            if(!$wa -> assetExists('script', 'tzportfolio.mediatype.grid_gallery.lightbox')){
                $wa -> registerScript('tzportfolio.mediatype.grid_gallery.lightbox', $root . '/js/lightbox.js',
                    array('version' => 'auto'), array('defer' => true), array('jquery', 'com_tz_portfolio.fancybox'));
            }
            $wa -> useScript('tzportfolio.mediatype.grid_gallery.lightbox');
        }
    }

    /**
     * The gallery of the article page: a grid, a masonry (CSS columns) or rows of equal height.
     *
     * @param   object  $gallery    Result of prepare()
     * @param   object  $params     The options of the view
     * @param   string  $title      Alternative text of images without a title
     */
    public static function renderGrid($gallery, $params, $title = ''){
        $esc    = static function($value){
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };
        $layout     = (string) $params -> get('mt_grid_gallery_type', 'masonry');
        $layout     = in_array($layout, self::LAYOUTS, true) ? $layout : 'masonry';
        $width      = max(50, min(2000, (int) $params -> get('mt_grid_gallery_width', 400)));
        $height     = max(50, min(2000, (int) $params -> get('mt_grid_gallery_height', 250)));
        $overlay    = $params -> get('mt_grid_image_title_position', 'under_image') === 'on_overlay';
        $view       = Text::_('PLG_MEDIATYPE_GRID_GALLERY_VIEW_IMAGE');

        $html   = '<div class="tz_portfolio_plus_grid_gallery tz-grid-gallery ' . $layout . '-container" data-tz-grid-gallery'
            . ' data-lightbox-buttons="' . $esc(json_encode(self::lightboxButtons($params))) . '"'
            . ' style="--tz-grid-width:' . $width . 'px;--tz-grid-height:' . $height . 'px">';

        foreach($gallery -> images as $image){
            $caption    = $image -> title;
            $html   .= '<div class="gallery-listing element"><div class="gallery-inner"><div class="gallery-image">'
                . '<a class="gallery-title" href="' . $esc($image -> url) . '" data-thumb="' . $esc($image -> thumb) . '"'
                . ' data-caption="' . $esc($caption) . '" aria-label="' . $esc($caption !== '' ? $caption : $view) . '">';

            if($caption !== '' && $overlay){
                $html   .= '<span class="image-caption on_overlay">' . $esc($caption) . '</span>';
            }

            $html   .= '<svg class="tz-grid-gallery__icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="1em" height="1em"'
                . ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">'
                . '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></a>'
                . '<img src="' . $esc($image -> thumb) . '" alt="' . $esc($caption !== '' ? $caption : $title) . '" loading="lazy"/>'
                . '</div>';

            if($caption !== '' && !$overlay){
                $html   .= '<p class="image-caption under_image">' . $esc($caption) . '</p>';
            }

            $html   .= '</div></div>';
        }

        return $html . '</div>';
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

        return '<div class="tz_portfolio_plus_grid_gallery">'
            . ($link !== '' ? '<a href="' . $esc($link) . '">' . $img . '</a>' : $img) . '</div>';
    }
}
