<?php
/*------------------------------------------------------------------------

# Leaderprice Addon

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

class PlgTZ_Portfolio_PlusContentLeaderpriceViewArticle extends JViewLegacy{

    protected $item             = null;
    protected $params           = null;
    protected $leaderprice          = null;
    protected $head             = false;

    public function display($tpl = null){
        $this -> item   = $this -> get('Item');
        $this -> items   = $this -> get('LeaderpriceItems');
        $state          = $this -> get('State');
        $params         = $state -> get('params');
        $this -> params = $params;
        if(!$this -> head && $params->get('getuikit_lib',1)) {
            $doc = JFactory::getDocument();
            $doc -> addStyleSheet('https://cdn.jsdelivr.net/npm/uikit@3.6.17/dist/css/uikit.min.css');
            $doc -> addScript('https://cdn.jsdelivr.net/npm/uikit@3.6.17/dist/js/uikit.min.js');
            $doc -> addScript('https://cdn.jsdelivr.net/npm/uikit@3.6.17/dist/js/uikit-icons.min.js');
            $this -> head   =   true;
        }
        if(isset($this -> items) && $this -> items) {
            foreach ($this->items as $_item) {
                $this->leaderprice  =   $_item -> value;
                $this->styleInit($_item -> value);
            }
        }
        parent::display($tpl);
    }

    protected function styleInit($item) {
        $addon_id = '#tz-portfolio-plus-leaderprice';
        $title_margin_top = (isset($item->title_margin_top) && $item->title_margin_top) ? $item->title_margin_top : '';
        $title_margin_bottom	= (isset($item->title_margin_bottom) && $item->title_margin_bottom) ? $item->title_margin_bottom : '';
        $title_color	= (isset($item->title_color) && $item->title_color) ? $item->title_color : '';
        //Css start
        $css = '';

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
            $css .= $addon_id . ' .tz-leaderprice-title {';
            $css .= $title_style;
            $css .= '}';
        }

        if(isset($item->title_color_hover) && $item->title_color_hover) {
            $css .= $addon_id . ' .tz-leaderprice-title{';
            $css .= 'transition:.3s;';
            $css .='}';
            $css .= $addon_id . ':hover .tz-leaderprice-title {';
            $css .= 'color:'.$item->title_color_hover.';';
            $css .='}';
        };

        $leader_style    =   '';
        if (isset($item->leader_font) && $item->leader_font) {
            $leader_style     .=      TZ_Portfolio_PlusContentHelper::font_style($item->leader_font);
        }
        if (isset($item->leader_color) && $item->leader_color) {
            $leader_style    .=  'color:'.$item->leader_color.';';
        }

        if($leader_style) {
            $css .= $addon_id . ' .tz-leader-title {';
            $css .= $leader_style;
            $css .= '}';
        }

        $price_style    =   '';
        if (isset($item->price_font) && $item->price_font) {
            $price_style     .=      TZ_Portfolio_PlusContentHelper::font_style($item->price_font);
        }
        if (isset($item->price_color) && $item->price_color) {
            $price_style    .=  'color:'.$item->price_color.';';
        }

        if($price_style) {
            $css .= $addon_id . ' .tz-leader-price {';
            $css .= $price_style;
            $css .= '}';
        }
        if (isset($item->card_style) && $item->card_style=='custom') {
            $card_style    =   '';
            if (isset($item->card_color) && $item->card_color) {
                $card_style    .=  'color:'.$item->card_color.';';
            }
            if (isset($item->card_background) && $item->card_background) {
                $card_style    .=  'background-color:'.$item->card_background.';';
            }
            if (isset($item->border_color) && $item->border_color) {
                $card_style    .=  'border-color:'.$item->border_color.';';
            }
            if (isset($item->border_radius) && $item->border_radius) {
                $card_style    .=  'border-radius:'.$item->border_radius.'px;';
            }
            if($card_style) {
                $css .= $addon_id . '{';
                $css .= $card_style;
                $css .= '}';
            }


            if (isset($item->card_border_width) && $item->card_border_width) {
                $border_width   =   TZ_Portfolio_PlusContentHelper::responsive_box_data($item->card_border_width, 'border-{key}-width');
                if ($border_width) {
                    if ($border_width->md) {
                        $css .= $addon_id . '{';
                        $css .= $border_width->md;
                        $css .= 'border-style: solid;';
                        $css .='}';
                    }

                    if ($border_width->sm) {
                        $css .= '@media (min-width: 768px) and (max-width: 991px) {';
                        $css .= $addon_id . '{';
                        $css .= $border_width->sm;
                        $css .= 'border-style: solid;';
                        $css .='}';
                        $css .='}';
                    }

                    if ($border_width->xs) {
                        $css .= '@media (max-width: 767px) {';
                        $css .= $addon_id . '{';
                        $css .= $border_width->xs;
                        $css .= 'border-style: solid;';
                        $css .='}';
                        $css .='}';
                    }
                }
            }
        }


        $addon_margin = '';
        $addon_margin_sm = "";
        $addon_margin_xs = "";
        if (isset($item->leaderprice_margin) && trim($item->leaderprice_margin)) {
            $margin        =   TZ_Portfolio_PlusContentHelper::padding_margin($item->leaderprice_margin, 'margin');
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

        $doc = JFactory::getDocument();
        $doc->addStyleDeclaration($css);
    }

}