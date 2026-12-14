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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Colors\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Colors\Site\Helper\ColorsHelper;

/**
 * Shows the palette of an article: on the article page (layout default) or in a listing (layout listing).
 */
class HtmlView extends BaseHtmlView
{
    protected $item         = null;
    protected $params       = null;
    protected $colors       = array();
    protected $showColors   = false;
    protected $showAco      = false;
    protected $aco          = '';
    protected $fileName     = '';
    protected $listing      = false;

    public function display($tpl = null){
        $this -> item       = $this -> get('Item');
        $this -> params     = $this -> get('State') -> get('params');
        $this -> colors     = array();
        $this -> aco        = '';
        $this -> listing    = $this -> getLayout() == 'listing';

        if($this -> item && !empty($this -> item -> id)){
            $options    = ColorsHelper::options(ColorsHelper::addonParams(), $this -> params);

            $this -> showColors = (bool) (int) ($this -> listing ? $options -> get('show_cat_colors', 0) : $options -> get('show_colors', 1));
            $this -> showAco    = (bool) (int) ($this -> listing ? $options -> get('show_cat_aco', 0) : $options -> get('show_aco', 1));

            if($this -> showColors || $this -> showAco){
                $this -> colors = array_map(array(ColorsHelper::class, 'hex'), ColorsHelper::palette($this -> item -> id));
            }

            if($this -> colors){
                if($this -> showAco){
                    $this -> aco        = base64_encode(ColorsHelper::aco(ColorsHelper::palette($this -> item -> id)));
                    $this -> fileName   = ColorsHelper::fileName($this -> item);
                }

                $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

                if(!$wa -> assetExists('style', 'tzportfolio.content.colors')){
                    $wa -> registerStyle('tzportfolio.content.colors', TZ_PortfolioUri::root()
                        . '/add-ons/content/colors/css/colors.css', array('version' => 'auto'));
                    $wa -> registerScript('tzportfolio.content.colors', TZ_PortfolioUri::root()
                        . '/add-ons/content/colors/js/colors.js', array('version' => 'auto'), array('defer' => true));
                }

                $wa -> useStyle('tzportfolio.content.colors');

                if($this -> showColors){
                    $wa -> useScript('tzportfolio.content.colors');
                }
            }
        }

        parent::display($tpl);
    }
}
