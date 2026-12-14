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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Feature\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Feature\Extension\SafeContent;

/**
 * Shows the feature boxes of an article: on the article page (layout default) or in a listing (layout listing).
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $data     = null;
    protected $blockId  = '';
    protected $listing  = false;

    private static int $instance = 0;

    public function display($tpl = null){
        $model  = $this -> getModel();

        $this -> item       = $model -> getItem();
        $this -> params     = $model -> getState('params');
        $this -> data       = null;
        $this -> listing    = $this -> getLayout() == 'listing';

        // The options of the add-on with the options of the article on top
        $addon      = AddonHelper::getPlugin('content', 'feature');
        $options    = new Registry($addon && isset($addon -> params) ? $addon -> params : null);

        if($this -> params instanceof Registry){
            $options -> merge($this -> params);
        }

        // For a listing the add-on has already looked at the option before it asked for this view
        $show   = $this -> listing ? 1 : $options -> get('feature_content_show', 1);

        if((int) $show){
            $data   = SafeContent::data($model -> getAddonData());

            if($data['tzportfolio_addon_features']){
                $this -> data       = $data;
                $this -> blockId    = 'tz-feature-' . (int) ($this -> item -> id ?? 0) . '-' . ++self::$instance;

                $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

                if(!$wa -> assetExists('style', 'tzportfolio.content.feature')){
                    $wa -> registerStyle('tzportfolio.content.feature', TZ_PortfolioUri::root()
                        . '/add-ons/content/feature/css/style.css', array('version' => 'auto'));
                }
                $wa -> useStyle('tzportfolio.content.feature');

                foreach($data['tzportfolio_addon_features'] as $feature){
                    if($feature['feature_type'] == 'icon' && $feature['feature_icon'] !== ''){
                        // The icon font that comes with Joomla
                        if($wa -> assetExists('style', 'fontawesome')){
                            $wa -> useStyle('fontawesome');
                        }
                        break;
                    }
                }

                foreach(SafeContent::webFonts(SafeContent::fonts($data)) as $family){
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
