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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Pricing_content\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Pricing_content\Extension\SafeContent;

/**
 * Shows the price boxes of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $data     = null;
    protected $blockId  = '';

    private static int $instance = 0;

    public function display($tpl = null){
        $model  = $this -> getModel();

        $this -> item   = $model -> getItem();
        $this -> params = $model -> getState('params');
        $this -> data   = null;

        if($this -> params && (int) $this -> params -> get('pricing_content_show', 1)){
            $data   = SafeContent::data($model -> getAddonData());

            if($data['prices']){
                $this -> data       = $data;
                $this -> blockId    = 'tz-pricing_content-' . (int) ($this -> item -> id ?? 0) . '-' . ++self::$instance;

                $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

                if(!$wa -> assetExists('style', 'tzportfolio.content.pricing_content')){
                    $wa -> registerStyle('tzportfolio.content.pricing_content', TZ_PortfolioUri::root()
                        . '/add-ons/content/pricing_content/css/style.css', array('version' => 'auto'));
                }
                $wa -> useStyle('tzportfolio.content.pricing_content');

                foreach(SafeContent::webFonts(array($data['title_font'], $data['meta_font'], $data['price_font'], $data['price_meta_font'], $data['description_font'])) as $family){
                    $name   = 'tzportfolio.font.' . md5($family);

                    if(!$wa -> assetExists('style', $name)){
                        $wa -> registerStyle($name, 'https://fonts.googleapis.com/css?family=' . str_replace(' ', '+', $family)
                            . ':100,100italic,200,200italic,300,300italic,400,400italic,500,500italic,600,600italic,'
                            . '700,700italic,800,800italic,900,900italic&display=swap');
                    }
                    $wa -> useStyle($name);
                }

                if($css = SafeContent::css($data, '#' . $this -> blockId)){
                    $wa -> addInlineStyle($css);
                }
            }
        }

        parent::display($tpl);
    }
}
