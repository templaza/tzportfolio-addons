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

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\WebAsset\WebAssetManager;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ArticleHelper;

/**
 * Categories view class for the Category package.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $head     = array();
    protected $form_builder          = null;

    public function display($tpl = null){
        $model = $this->getModel();
        $this -> gallery          = $model -> getAddonData();
        $this -> item            = $model -> getItem();
        $this -> params         = $model -> getState('params');
        $this->styleInit($this->gallery);

        parent::display($tpl);
    }

    protected function styleInit($item) {
        $params = $this -> params;
        $addon_id = '#tz-portfolio-gallery';
        $title_margin_top = (isset($item->title_margin_top) && $item->title_margin_top) ? $item->title_margin_top : '';
        $title_margin_bottom	= (isset($item->title_margin_bottom) && $item->title_margin_bottom) ? $item->title_margin_bottom : '';
        $title_color	= (isset($item->title_color) && $item->title_color) ? $item->title_color : '';
        //Css start
        $css = '';

        $title_style    =   '';
        if (isset($item->title_font) && $item->title_font) {
            $title_style     .=      ArticleHelper::font_style($item->title_font);
        }
        if ($title_margin_top) {
            $title_style    .=  'margin-top:'.$title_margin_top.'px;';
        }
        if ($title_margin_bottom) {
            $title_style    .=  'margin-bottom:'.$title_margin_bottom.'px;';
        }
        if ($title_color) {
            $title_style    .=  'color:'.$title_color.';';
        }

        if($title_style) {
            $css .= $addon_id . ' .tz-gallery-title {';
            $css .= $title_style;
            $css .= '}';
        }

        if(isset($item->title_color_hover) && $item->title_color_hover) {
            $css .= $addon_id . ' .tz-gallery-title{';
            $css .= 'transition:.3s;';
            $css .='}';
            $css .= $addon_id . ':hover .tz-gallery-title {';
            $css .= 'color:'.$item->title_color_hover.';';
            $css .='}';
        };
        $doc = Factory::getApplication()->getDocument()->getWebAssetManager();
        $doc->useStyle('com_tz_portfolio.fancybox');
        $doc->useScript('com_tz_portfolio.fancybox');
        $doc->registerAndUseStyle('tzportfolio.content.gallery', 'components/com_tz_portfolio/add-ons/content/gallery/css/style.css');
        $doc->registerAndUseScript('tzportfolio.content.gallery', 'components/com_tz_portfolio/add-ons/content/gallery/js/lightbox.min.js');
        if ($css) {
            $doc->addInlineStyle($css);
        }

        $width          =   $params->get('mt_gallery_width','400');
        $height         =   $params->get('mt_gallery_height','250');
        $gallerytype    =   $params->get('mt_gallery_type','masonry');
        if ($gallerytype == 'grid') {
            $doc -> addInlineStyle('.tz_portfolio_gallery.grid-container{grid-template-columns: repeat(auto-fill, minmax('.$width.'px, 1fr));}.tz_portfolio_gallery.grid-container .gallery-listing{height:'.$height.'px;}');
        } elseif ($gallerytype == 'horizontal_masonry') {
            $style  =   '.tz_portfolio_gallery.horizontal_masonry-container .gallery-listing{height:'.$height.'px;}';
            for ($i = 0; $i<count($this->gallery->url); $i++) {
                $style      .=   '.tz_portfolio_plus_gallery.horizontal_masonry-container .gallery-listing:nth-child('.($i+1).') {width: '.(rand(150,500)).'px;}';
            }
            $doc -> addInlineStyle($style);
        } elseif ($gallerytype == 'carousel') {
            $loadUikit = ComponentHelper::getParams('com_tz_portfolio')->get('enable_uikit', 1);
            if ($loadUikit) {
                $doc->useStyle('com_tz_portfolio.uikit');
                $doc->useScript('com_tz_portfolio.uikit');
                if ($params->get('mt_gallery_carousel_navigation', 1)) {
                    $doc->useScript('com_tz_portfolio.uikiticon');
                }
            }
            $doc->registerAndUseScript('tzportfolio.content.gallery.carousel',
                'components/com_tz_portfolio/add-ons/content/gallery/js/carousel.js',
                [], ['defer' => true], $loadUikit ? ['com_tz_portfolio.uikit'] : []);
        }

        $lightboxopt    =   $params->get('gallery_lightbox_option',['zoom', 'slideShow', 'fullScreen', 'thumbs', 'close']);
        if (is_array($lightboxopt)) {
            for ($i = 0 ; $i< count($lightboxopt); $i++) {
                $lightboxopt[$i]  =   '"'.$lightboxopt[$i].'"';
            }
        }

        $lightboxopt=   is_array($lightboxopt) ? implode(',', $lightboxopt) : '';

        $doc -> addInlineScript('var gallery_lightbox_buttons = ['.$lightboxopt.'];');
    }
}
