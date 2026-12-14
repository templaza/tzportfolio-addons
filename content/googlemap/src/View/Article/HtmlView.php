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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Googlemap\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Googlemap\Site\Helper\MapHelper;

/**
 * Shows the map (layout default) or the address line (layout maptitle) of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $map      = null;
    protected $address  = '';

    public function display($tpl = null){
        $this -> item       = $this -> get('Item');
        $this -> params     = $this -> get('State') -> get('params');
        $this -> map        = null;
        $this -> address    = '';

        if($this -> item && $this -> params){
            $this -> address    = trim(strip_tags((string) $this -> params -> get('address_title', '')));

            if($this -> getLayout() != 'maptitle'){
                $this -> map    = MapHelper::config($this -> params);
            }

            if($this -> map || $this -> address !== ''){
                $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();
                $base   = TZ_PortfolioUri::root() . '/add-ons/content/googlemap';

                if(!$wa -> assetExists('style', 'tzportfolio.content.googlemap')){
                    $wa -> registerStyle('tzportfolio.content.googlemap', $base . '/css/style.css',
                        array('version' => 'auto'));
                    $wa -> registerScript('tzportfolio.content.googlemap', $base . '/js/map.js',
                        array('version' => 'auto'), array('defer' => true));
                }
                $wa -> useStyle('tzportfolio.content.googlemap');

                // The script is only needed for the map made with an API key
                if($this -> map && $this -> map['key'] !== ''){
                    $wa -> useScript('tzportfolio.content.googlemap');
                }
            }
        }

        parent::display($tpl);
    }
}
