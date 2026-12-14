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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Gallery\Site\View\Article;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Article view of the Gallery add-on.
 */
class HtmlView extends BaseHtmlView
{
    protected $item             = null;
    protected $params           = null;
    protected $gallery          = null;
    protected $galleryId        = '';
    protected $lightboxButtons  = array();

    private static int $instance = 0;

    public function display($tpl = null){
        $model      = $this -> getModel();
        $gallery    = $model -> getAddonData();

        $this -> gallery    = is_object($gallery) ? $gallery : null;
        $this -> item       = $model -> getItem();
        $this -> params     = $model -> getState('params');
        $this -> galleryId  = 'tz-portfolio-gallery-' . (int) ($this -> item -> id ?? 0) . '-' . ++self::$instance;

        if($this -> gallery && $this -> params && $this -> params -> get('mt_gallery_show', 1)
            && $this -> imageCount()){
            $this -> styleInit($this -> gallery);
        }

        parent::display($tpl);
    }

    protected function imageCount(){
        $content    = $this -> gallery -> gallery_content ?? null;

        return is_object($content) && isset($content -> gallery_image) ? count((array) $content -> gallery_image) : 0;
    }

    /**
     * The options are typed by editors: only numbers, colours and known font values reach the CSS.
     */
    protected function styleInit($item) {
        $params     = $this -> params;
        $selector   = '#' . $this -> galleryId;
        $number     = static function($value){
            return is_scalar($value) && preg_match('/^-?\d{1,4}(?:\.\d{1,3})?$/D', (string) $value) ? (string) $value : '';
        };
        $color      = static function($value){
            $value  = is_scalar($value) ? trim((string) $value) : '';
            return preg_match('/^(?:#[0-9a-f]{3,8}|(?:rgb|rgba|hsl|hsla)\([0-9.,%\s]+\)|transparent|inherit|currentColor)$/iD', $value)
                ? $value : '';
        };
        $length     = static function($value){
            $value  = is_scalar($value) ? trim((string) $value) : '';
            return preg_match('/^-?(?:\d{1,4}(?:\.\d{1,3})?|\.\d{1,3})(?:px|rem|em|%|vh|vw)?$/D', $value) ? $value : '';
        };

        $style  = '';

        $font   = $item -> title_font ?? '';
        $font   = is_string($font) ? json_decode($font, true) : json_decode(json_encode($font), true);
        if(is_array($font)){
            $patterns   = array(
                'fontFamily'        => array('font-family', '/^[a-zA-Z0-9 -]{1,80}$/D'),
                'fontWeight'        => array('font-weight', '/^(?:[1-9]00|normal|bold)$/D'),
                'fontStyle'         => array('font-style', '/^(?:normal|italic|oblique)$/D'),
                'textTransform'     => array('text-transform', '/^(?:none|uppercase|lowercase|capitalize)$/D'),
                'textDecoration'    => array('text-decoration', '/^(?:none|underline|line-through|overline)$/D'),
            );
            foreach($patterns as $key => $rule){
                if(isset($font[$key]) && is_scalar($font[$key]) && preg_match($rule[1], (string) $font[$key])){
                    $style  .= $rule[0] . ':' . ($key == 'fontFamily' ? '"' . $font[$key] . '"' : $font[$key]) . ';';
                }
            }
            foreach(array('fontSize' => 'font-size', 'lineHeight' => 'line-height', 'letterSpacing' => 'letter-spacing') as $key => $property){
                if(($value = $length($font[$key] ?? '')) !== ''){
                    $style  .= $property . ':' . $value . ';';
                }
            }
        }

        if(($value = $number($item -> title_margin_top ?? '')) !== ''){
            $style  .= 'margin-top:' . $value . 'px;';
        }
        if(($value = $number($item -> title_margin_bottom ?? '')) !== ''){
            $style  .= 'margin-bottom:' . $value . 'px;';
        }
        if(($value = $color($item -> title_color ?? '')) !== ''){
            $style  .= 'color:' . $value . ';';
        }

        $css    = $style !== '' ? $selector . ' .tz-gallery-title{' . $style . '}' : '';

        if(($value = $color($item -> title_color_hover ?? '')) !== ''){
            $css    .= $selector . ' .tz-gallery-title{transition:.3s;}'
                . $selector . ':hover .tz-gallery-title{color:' . $value . ';}';
        }

        // Layout of the chosen gallery type
        $width  = max(50, min(2000, (int) $params -> get('mt_gallery_width', 400)));
        $height = max(50, min(2000, (int) $params -> get('mt_gallery_height', 250)));
        $type   = (string) $params -> get('mt_gallery_type', 'masonry');

        if($type == 'grid'){
            $css    .= $selector . ' .grid-container{grid-template-columns:repeat(auto-fill,minmax(min(' . $width . 'px,100%),1fr));}'
                . $selector . ' .grid-container .gallery-listing{height:' . $height . 'px;}';
        }elseif($type == 'horizontal_masonry'){
            $css    .= $selector . ' .horizontal_masonry-container .gallery-listing{height:' . $height . 'px;}';
            // Varied but stable widths: the same gallery looks the same on every visit
            for($i = 0, $count = $this -> imageCount(); $i < $count; $i++){
                $css    .= $selector . ' .horizontal_masonry-container .gallery-listing:nth-child(' . ($i + 1) . '){width:'
                    . (150 + (crc32($this -> galleryId . ':' . $i) % 351)) . 'px;}';
            }
        }elseif($type != 'carousel'){
            $css    .= $selector . ' .masonry-container{column-width:' . $width . 'px;}';
        }

        $root   = TZ_PortfolioUri::root() . '/add-ons/content/gallery';
        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();

        if(!$wa -> assetExists('style', 'tzportfolio.content.gallery')){
            $wa -> registerStyle('tzportfolio.content.gallery', $root . '/css/style.css', array('version' => 'auto'));
        }
        $wa -> useStyle('tzportfolio.content.gallery');

        if($type == 'carousel'){
            if(!$wa -> assetExists('script', 'tzportfolio.content.gallery.carousel')){
                $wa -> registerScript('tzportfolio.content.gallery.carousel', $root . '/js/carousel.js',
                    array('version' => 'auto'), array('defer' => true));
            }
            $wa -> useScript('tzportfolio.content.gallery.carousel');
        }else{
            // The lightbox is Fancybox from the component, which needs jQuery
            $allowed    = array('zoom', 'share', 'slideShow', 'fullScreen', 'download', 'thumbs', 'close');
            $buttons    = $params -> get('gallery_lightbox_option', array('zoom', 'slideShow', 'fullScreen', 'thumbs', 'close'));
            $buttons    = is_string($buttons) ? json_decode($buttons, true) : (array) $buttons;

            $this -> lightboxButtons    = array_values(array_intersect($allowed, is_array($buttons) ? $buttons : array()));

            $wa -> useStyle('com_tz_portfolio.fancybox');
            $wa -> useScript('jquery');
            $wa -> useScript('com_tz_portfolio.fancybox');
            if(!$wa -> assetExists('script', 'tzportfolio.content.gallery.lightbox')){
                $wa -> registerScript('tzportfolio.content.gallery.lightbox', $root . '/js/lightbox.js',
                    array('version' => 'auto'), array('defer' => true), array('jquery', 'com_tz_portfolio.fancybox'));
            }
            $wa -> useScript('tzportfolio.content.gallery.lightbox');
        }

        if($css){
            $wa -> addInlineStyle($css);
        }
    }
}
