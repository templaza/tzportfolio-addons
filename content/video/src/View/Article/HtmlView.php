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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Video\Site\View\Article;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Article view of the Video add-on.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $video    = null;
    protected $videoId  = '';

    private static int $instance = 0;

    public function display($tpl = null){
        $model  = $this -> getModel();
        $video  = $model -> getAddonData();

        $this -> video      = is_object($video) ? $video : null;
        $this -> item       = $model -> getItem();
        $this -> params     = $model -> getState('params');
        $this -> videoId    = 'tz-portfolio-video-' . (int) ($this -> item -> id ?? 0) . '-' . ++self::$instance;

        if($this -> video && !empty($this -> video -> video_url)){
            $this -> styleInit($this -> video);
        }

        parent::display($tpl);
    }

    /**
     * The title options are typed by editors: only numbers, colours and known font values reach the CSS.
     */
    protected function styleInit($item) {
        $selector   = '#' . $this -> videoId;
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

        $css    = $style !== '' ? $selector . ' .tz-video-title{' . $style . '}' : '';

        if(($value = $color($item -> title_color_hover ?? '')) !== ''){
            $css    .= $selector . ' .tz-video-title{transition:.3s;}'
                . $selector . ':hover .tz-video-title{color:' . $value . ';}';
        }

        $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();
        if(!$wa -> assetExists('style', 'tzportfolio.content.video')){
            $wa -> registerStyle('tzportfolio.content.video', TZ_PortfolioUri::root()
                . '/add-ons/content/video/css/style.css', array('version' => 'auto'));
        }
        $wa -> useStyle('tzportfolio.content.video');

        if($css){
            $wa -> addInlineStyle($css);
        }
    }
}
