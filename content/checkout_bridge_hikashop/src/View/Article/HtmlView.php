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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Checkout_bridge_hikashop\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\CategoriesHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Checkout_bridge_hikashop\Site\Helper\HikashopHelper;

/**
 * The product of an article: price, details and the add to cart button.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $options  = null;
    protected $offer    = null;

    public function display($tpl = null){
        $this -> item       = $this -> get('Item');
        $this -> params     = $this -> get('State') -> get('params');
        $this -> offer      = null;

        $item   = $this -> item;

        if($item && !empty($item -> id)){
            // The options of the add-on, then of the menu or module, of the main category and of the article
            $category   = null;

            try{
                $main       = !empty($item -> catid) ? CategoriesHelper::getCategoriesById($item -> catid) : null;
                $category   = is_object($main) && isset($main -> params) && is_string($main -> params) ? $main -> params : null;
            }catch(\Throwable $e){
                $category   = null;
            }

            $this -> options    = HikashopHelper::options($this -> params, $category,
                isset($item -> attribs) && is_string($item -> attribs) ? $item -> attribs : null);

            $id = HikashopHelper::productId($this -> options -> get('purchase_choose_product', 0));

            if($id){
                $this -> offer  = HikashopHelper::product($id, (bool) (int) $this -> options -> get('show_brand', 0));
            }
        }

        if($this -> offer){
            $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();
            $base   = TZ_PortfolioUri::root() . '/add-ons/content/checkout_bridge_hikashop';

            if(!$wa -> assetExists('style', 'tzportfolio.content.checkout_bridge_hikashop')){
                $wa -> registerStyle('tzportfolio.content.checkout_bridge_hikashop', $base . '/css/style.css',
                    array('version' => 'auto'));
                $wa -> registerScript('tzportfolio.content.checkout_bridge_hikashop', $base . '/js/cart.js',
                    array('version' => 'auto'), array('defer' => true));
            }

            $wa -> useStyle('tzportfolio.content.checkout_bridge_hikashop')
                -> useScript('tzportfolio.content.checkout_bridge_hikashop');
        }

        parent::display($tpl);
    }
}
