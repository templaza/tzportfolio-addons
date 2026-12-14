<?php
/*------------------------------------------------------------------------

# Pricing_Content Addon

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2021 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;
JHtml::addIncludePath(JPATH_COMPONENT.'/helpers');

class PlgTZ_Portfolio_PlusContentPricing_ContentViewArticle extends JViewLegacy{

    protected $item             = null;
    protected $params           = null;
    protected $pricing_content          = null;
    protected $head             = false;

    public function display($tpl = null){
        $this -> item   = $this -> get('Item');
        $this -> items   = $this -> get('Pricing_ContentItems');
        $state          = $this -> get('State');
        $params         = $state -> get('params');
        $this -> params = $params;
        if(isset($this -> items) && $this -> items) {
            foreach ($this->items as $_item) {
                $this->pricing_content  =   $_item -> value;
                $this->styleInit($_item -> value);
            }
        }
        parent::display($tpl);
    }

    protected function styleInit($item) {
        $addon_id = '.pricing-content-container';

        //Css start
        $css = '';

        // Title style
        $title_margin_top = (isset($item->title_margin_top) && $item->title_margin_top) ? $item->title_margin_top : '';
        $title_margin_bottom	= (isset($item->title_margin_bottom) && $item->title_margin_bottom) ? $item->title_margin_bottom : '';
        $title_color	= (isset($item->title_color) && $item->title_color) ? $item->title_color : '';
        $title_style    =   '';

        if (isset($item->title_font) && $item->title_font) {
            $title_style     .=      TZ_Portfolio_PlusContentHelper::font_style($item->title_font);
        }
        if ($title_margin_top) {
            $title_style    .=  'margin-top:'.$title_margin_top.'px !important;';
        }
        if ($title_margin_bottom) {
            $title_style    .=  'margin-bottom:'.$title_margin_bottom.'px !important;';
        }
        if ($title_color) {
            $title_style    .=  'color:'.$title_color.';';
        }

        if($title_style) {
            $css .= $addon_id . ' .tz-pricing-content-title {';
            $css .= $title_style;
            $css .= '}';
        }

        // Price style
        $price_margin_top = (isset($item->price_margin_top) && $item->price_margin_top) ? $item->price_margin_top : '';
        $price_margin_bottom	= (isset($item->price_margin_bottom) && $item->price_margin_bottom) ? $item->price_margin_bottom : '';
        $price_color	= (isset($item->price_color) && $item->price_color) ? $item->price_color : '';
        $price_style    =   '';
        if (isset($item->price_font) && $item->price_font) {
            $price_style     .=      TZ_Portfolio_PlusContentHelper::font_style($item->price_font);
        }
        if ($price_margin_top) {
            $price_style    .=  'margin-top:'.$price_margin_top.'px !important;';
        }
        if ($price_margin_bottom) {
            $price_style    .=  'margin-bottom:'.$price_margin_bottom.'px !important;';
        }
        if ($price_color) {
            $price_style    .=  'color:'.$price_color.';';
        }

        if($price_style) {
            $css .= $addon_id . ' .tz-pricing-content-price {';
            $css .= $price_style;
            $css .= '}';
        }

        // Meta style
        $meta_margin_top = (isset($item->meta_margin_top) && $item->meta_margin_top) ? $item->meta_margin_top : '';
        $meta_margin_bottom	= (isset($item->meta_margin_bottom) && $item->meta_margin_bottom) ? $item->meta_margin_bottom : '';
        $meta_color	= (isset($item->meta_color) && $item->meta_color) ? $item->meta_color : '';
        $meta_style    =   '';
        if (isset($item->meta_font) && $item->meta_font) {
            $meta_style     .=      TZ_Portfolio_PlusContentHelper::font_style($item->meta_font);
        }
        if ($meta_margin_top) {
            $meta_style    .=  'margin-top:'.$meta_margin_top.'px !important;';
        }
        if ($meta_margin_bottom) {
            $meta_style    .=  'margin-bottom:'.$meta_margin_bottom.'px !important;';
        }
        if ($meta_color) {
            $meta_style    .=  'color:'.$meta_color.';';
        }

        if($meta_style) {
            $css .= $addon_id . ' .tz-pricing-content-meta {';
            $css .= $meta_style;
            $css .= '}';
        }

        // Price Meta style
        $price_meta_margin_top = (isset($item->price_meta_margin_top) && $item->price_meta_margin_top) ? $item->price_meta_margin_top : '';
        $price_meta_margin_bottom	= (isset($item->price_meta_margin_bottom) && $item->price_meta_margin_bottom) ? $item->price_meta_margin_bottom : '';
        $price_meta_color	= (isset($item->price_meta_color) && $item->price_meta_color) ? $item->price_meta_color : '';
        $price_meta_style    =   '';
        if (isset($item->price_meta_font) && $item->price_meta_font) {
            $price_meta_style     .=      TZ_Portfolio_PlusContentHelper::font_style($item->price_meta_font);
        }
        if ($price_meta_margin_top) {
            $price_meta_style    .=  'margin-top:'.$price_meta_margin_top.'px !important;';
        }
        if ($price_meta_margin_bottom) {
            $price_meta_style    .=  'margin-bottom:'.$price_meta_margin_bottom.'px !important;';
        }
        if ($price_meta_color) {
            $price_meta_style    .=  'color:'.$price_meta_color.';';
        }

        if($price_meta_style) {
            $css .= $addon_id . ' .tz-pricing-content-price-meta {';
            $css .= $price_meta_style;
            $css .= '}';
        }

        // Description style;
        $description_style    =   '';
        if (isset($item->description_font) && $item->description_font) {
            $description_style     .=      TZ_Portfolio_PlusContentHelper::font_style($item->description_font);
        }

        if($description_style) {
            $css .= $addon_id . ' .tz-pricing-content-description {';
            $css .= $description_style;
            $css .= '}';
        }

        $addon_margin = '';
        $addon_margin_sm = "";
        $addon_margin_xs = "";
        if (isset($item->pricing_content_margin) && trim($item->pricing_content_margin)) {
            $margin             =   TZ_Portfolio_PlusContentHelper::padding_margin($item->pricing_content_margin, 'margin');
            if ($margin) {
                $addon_margin       .=  $margin->md;
                $addon_margin_sm    .=  $margin->sm;
                $addon_margin_xs    .=  $margin->xs;
                if ($addon_margin) {
                    $css .= $addon_id . '{';
                    $css .= $addon_margin;
                    $css .='}';
                }

                if ($addon_margin_sm) {
                    $css .= '@media (min-width: 768px) and (max-width: 991px) {';
                    $css .= $addon_id . '{';
                    $css .= $addon_margin_sm;
                    $css .='}';
                    $css .='}';
                }

                if ($addon_margin_xs) {
                    $css .= '@media (max-width: 767px) {';
                    $css .= $addon_id . '{';
                    $css .= $addon_margin_xs;
                    $css .='}';
                    $css .='}';
                }
            }
        }

        $button_padding = '';
        $button_padding_sm = '';
        $button_padding_xs = '';

        if (isset($item->pricing_content_submit_padding) && trim($item->pricing_content_submit_padding)) {
            $padding      =   TZ_Portfolio_PlusContentHelper::padding_margin($item->pricing_content_submit_padding, 'padding');
            if ($padding) {
                $button_padding       .=  $padding->md;
                $button_padding_sm    .=  $padding->sm;
                $button_padding_xs    .=  $padding->xs;
                if ($button_padding) {
                    $css .= $addon_id . ' .tzportfolio-form-builer-submit {';
                    $css .= $button_padding;
                    $css .='}';
                }

                if ($button_padding_sm) {
                    $css .= '@media (min-width: 768px) and (max-width: 991px) {';
                    $css .= $addon_id . ' .tzportfolio-form-builer-submit {';
                    $css .= $button_padding_sm;
                    $css .='}';
                    $css .='}';
                }

                if ($button_padding_xs) {
                    $css .= '@media (max-width: 767px) {';
                    $css .= $addon_id . ' .tzportfolio-form-builer-submit {';
                    $css .= $button_padding_xs;
                    $css .='}';
                    $css .='}';
                }
            }
        }

        $doc = JFactory::getDocument();
        $doc->addStyleDeclaration($css);
    }

}