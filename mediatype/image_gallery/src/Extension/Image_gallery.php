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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use Joomla\CMS\WebAsset\WebAssetManager;
use Psr\Container\ContainerInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

defined('_JEXEC') or die;

/**
 * Field Image Add-On
 */
class Image_gallery extends AddOn
{
    protected $autoloadLanguage = true;

    public function boot(ContainerInterface $container){
        parent::boot($container);

        // Register styles & scripts
        $doc    = Factory::getDocument();
        /* @var WebAssetManager $wa */
        $wa     = $doc -> getWebAssetManager();

        $wa -> registerStyle('com_tz_portfolio.addon.mediatype.image_gallery.flexslider',
            Uri::root().'/components/com_tz_portfolio/add-ons/mediatype/image_gallery/css/flexslider.css');
        $wa -> registerStyle('com_tz_portfolio.addon.mediatype.image_gallery',
            Uri::root().'/components/com_tz_portfolio/add-ons/mediatype/image_gallery/css/style.css');
        $wa -> registerStyle('com_tz_portfolio.addon.mediatype.image_gallery.admin-style',
            Uri::root().'/components/com_tz_portfolio/add-ons/mediatype/image_gallery/admin/css/style.css');
        $wa -> registerScript('com_tz_portfolio.addon.mediatype.image_gallery.flexslider',
            Uri::root().'/components/com_tz_portfolio/add-ons/mediatype/image_gallery/js/jquery.flexslider-min.js',
            [],[],['jquery']);
        $wa -> registerScript('com_tz_portfolio.addon.mediatype.image_gallery.image_gallery_uploader',
            Uri::root().'/components/com_tz_portfolio/add-ons/mediatype/image_gallery/admin/js/image_gallery_uploader.js',
            [],[],['jquery']);
        $wa -> registerScript('com_tz_portfolio.addon.mediatype.image_gallery.lightbox',
            Uri::root().'/components/com_tz_portfolio/add-ons/mediatype/image_gallery/js/lightbox.js',
            [],[],['jquery']);
        $wa -> registerScript('com_tz_portfolio.addon.mediatype.image_gallery.style_ui',
            Uri::root().'/components/com_tz_portfolio/add-ons/mediatype/image_gallery/admin/js/style-ui.js',
            [],[],['jquery', 'com_tz_portfolio.jquery-ui']);
    }

    // Display html for views in front-end.
    public function onContentDisplayMediaType($context, &$article, $params, $page = 0, $layout = null){
        if($article){
            if($media = $article -> media){
                if(isset($media -> image_gallery)){
                    $image_gallery  = clone($media -> image_gallery);
                    if(isset($image_gallery -> url) && !empty($image_gallery -> url)
                        && count($image_gallery -> url)){
                        $image_gallery -> thumb_url = array();
                        foreach($image_gallery -> url as $i => &$url) {
                            if (preg_match('/media\/tz_portfolio_plus\/article\/cache/i', $url)) {
                                $image_url_ext  = File::getExt($url);
                                if($thumb_size = $params -> get('mt_img_gallery_thumb_size','o')){
                                    $thumb_url      = str_replace('.' . $image_url_ext, '_' . $thumb_size . '.'
                                        . $image_url_ext, $url);
                                    $thumb_url      = Uri::root() . $thumb_url;
                                    $image_gallery -> thumb_url[$i] = $thumb_url;
                                }
                                if($size = $params -> get('mt_img_gallery_size','o')){
                                    $image_url      = str_replace('.' . $image_url_ext, '_' . $size . '.'
                                        . $image_url_ext, $url);
                                    if (isset($image_gallery->featured) && $url == $image_gallery->featured) {
                                        $image_gallery->thumbnail   =   Uri::root() . $image_url;
                                    }
                                    $url            = Uri::root() . $image_url;
                                }
                            } else {
                                if($thumb_size = $params -> get('mt_img_gallery_thumb_size','o')){
                                    if ($thumb_size!='o') {
                                        $thumb_url      =   'images/tz_portfolio/image_gallery/'.$article->id.'/resize/'
                                            . File::stripExt($url)
                                            . '_' . $thumb_size . '.' . File::getExt($url);
                                    } else {
                                        $thumb_url      =   'images/tz_portfolio/image_gallery/'.$article->id.'/'.$url;
                                    }

                                    $thumb_url      = Uri::root() . $thumb_url;
                                    $image_gallery -> thumb_url[$i] = $thumb_url;
                                }
                                $size = $params -> get('mt_cat_img_gallery_size','o');
                                $tmp        =   $url;
                                if ($size != 'o') {
                                    $url  =   Uri::root() .'images/tz_portfolio/image_gallery/'.$article->id.'/resize/'
                                        . File::stripExt($url)
                                        . '_' . $size . '.' . File::getExt($url);
                                } else {
                                    $url  =   Uri::root() .'images/tz_portfolio/image_gallery/'.$article -> id.'/'.$url;
                                }
                                if (isset($image_gallery->featured) && $tmp == $image_gallery->featured) {
                                    $image_gallery->thumbnail   =   $url;
                                }
                            }

                        }
                    }
                    $this -> setVariable('slider', $image_gallery);
                }
            }
            $this -> setVariable('item', $article);
            return parent::onContentDisplayMediaType($context, $article, $params, $page, $layout);
        }
    }
}