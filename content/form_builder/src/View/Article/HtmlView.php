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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Form_builder\Site\View\Article;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ArticleHelper;

/**
 * Article view of the Form Builder add-on.
 */
class HtmlView extends BaseHtmlView
{
    protected $item             = null;
    protected $params           = null;
    protected $form_builder     = null;
    protected $fields           = array();
    protected $captcha          = null;
    protected $captchaNumbers   = array();
    protected $formId           = '';

    public function display($tpl = null){
        $model  = $this -> getModel();

        $this -> item           = $model -> getItem();
        $this -> params         = $model -> getState('params');
        $this -> form_builder   = $model -> getForm();
        $this -> formId         = 'tz-portfolio-form-builder-' . (int) ($this -> item -> id ?? 0);

        if(!$this -> form_builder || !$this -> params -> get('form_builder_show', 1)){
            return;
        }

        // The form posts back to the article: answer with JSON and stop
        if($model -> isSubmitted()){
            $app    = Factory::getApplication();
            $app -> setHeader('Content-Type', 'application/json; charset=utf-8', true);
            $app -> sendHeaders();
            echo json_encode($model -> submit());
            $app -> close();
        }

        $this -> fields     = $model -> getFields($this -> form_builder);
        $this -> captcha    = $model -> getCaptchaPlugin($this -> form_builder);

        if($this -> captcha === ''){
            $this -> captchaNumbers = $model -> getCaptchaNumbers(true);
        }

        $this -> styleInit($this -> form_builder);

        parent::display($tpl);
    }

    protected function styleInit($item) {
        $selector   = '#' . $this -> formId;
        $number     = static function($value){
            return is_scalar($value) && preg_match('/^-?\d{1,4}(?:\.\d{1,3})?$/D', (string) $value) ? (string) $value : '';
        };
        $color      = static function($value){
            $value  = is_scalar($value) ? trim((string) $value) : '';
            return preg_match('/^(?:#[0-9a-f]{3,8}|(?:rgb|rgba|hsl|hsla)\([0-9.,%\s]+\)|transparent|inherit|currentColor)$/iD', $value)
                ? $value : '';
        };
        // Values built by the core helpers end up in a <style> tag: nothing may close a rule or the tag
        $safe       = static function($css){
            return is_string($css) && !preg_match('/[{}<>\\\\]|\/\*/', $css) ? $css : '';
        };

        $css    = '';
        $style  = '';

        if(!empty($item -> title_font) && is_string($item -> title_font)){
            $style  .= $safe(ArticleHelper::font_style($item -> title_font));
        }
        if(($value = $number($item -> title_margin_top ?? '')) !== ''){
            $style  .= 'margin-top:' . $value . 'px !important;';
        }
        if(($value = $number($item -> title_margin_bottom ?? '')) !== ''){
            $style  .= 'margin-bottom:' . $value . 'px !important;';
        }
        if(($value = $color($item -> title_color ?? '')) !== ''){
            $style  .= 'color:' . $value . ';';
        }
        if($style !== ''){
            $css    .= $selector . ' .tz-form_builder-title{' . $style . '}';
        }
        if(($value = $color($item -> title_color_hover ?? '')) !== ''){
            $css    .= $selector . ' .tz-form_builder-title{transition:.3s;}'
                . $selector . ':hover .tz-form_builder-title{color:' . $value . ';}';
        }

        $responsive = array(
            'form_builder_margin'           => array('margin', $selector),
            'form_builder_submit_padding'   => array('padding', $selector . ' .tzportfolio-form-builer-submit'),
        );
        $media      = array('md' => '', 'sm' => '@media (min-width: 768px) and (max-width: 991px)',
            'xs' => '@media (max-width: 767px)');

        foreach($responsive as $key => $rule){
            if(empty($item -> $key) || !is_string($item -> $key) || !trim($item -> $key)){
                continue;
            }
            if($sizes = ArticleHelper::padding_margin($item -> $key, $rule[0])){
                foreach($media as $size => $query){
                    $value  = $safe($sizes -> $size ?? '');
                    if($value !== ''){
                        $css    .= ($query ? $query . '{' : '') . $rule[1] . '{' . $value . '}' . ($query ? '}' : '');
                    }
                }
            }
        }

        Text::script('TZPORTFOLIO_FORMBUILDER_SENT_MAIL_FAILED');

        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();
        $base   = TZ_PortfolioUri::root() . '/add-ons/content/form_builder';

        if(!$wa -> assetExists('style', 'tzportfolio.content.form_builder')){
            $wa -> registerStyle('tzportfolio.content.form_builder', $base . '/css/style.css', array('version' => 'auto'));
        }
        if(!$wa -> assetExists('script', 'tzportfolio.content.form_builder')){
            $wa -> registerScript('tzportfolio.content.form_builder', $base . '/js/script.js',
                array('version' => 'auto'), array('defer' => true), array('core'));
        }
        $wa -> useStyle('tzportfolio.content.form_builder') -> useScript('tzportfolio.content.form_builder');

        if($css){
            $wa -> addInlineStyle($css);
        }
    }
}
