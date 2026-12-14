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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Checkout_bridge_hikashop\Extension;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Checkout_bridge_hikashop\Site\Helper\HikashopHelper;

defined('_JEXEC') or die;

/**
 * Checkout Bridge HikaShop add-on: shows the price of a HikaShop product with an add to cart
 * button on an article. The product is chosen in the options of the article.
 */
class Checkout_bridge_hikashop extends AddOn
{
    protected $autoloadLanguage = true;

    /**
     * The product of an article in the listings.
     */
    public function onContentDisplayListView($context, &$article, $params, $page = 0, $layout = 'default', $module = null){
        list($extension, $vName)    = array_pad(explode('.', (string) $context, 2), 2, '');

        if($extension != 'com_tz_portfolio' || $vName == 'article' || !$this -> hasProduct($article, $params)){
            return null;
        }

        // Every listing uses the Article view of the add-on
        return $this -> _getViewHtml('com_tz_portfolio.article', $article, $params, 'default');
    }

    /**
     * The product of an article in the modules.
     */
    public function onAfterDisplayAdditionInfo($context, &$article, $params, $page = 0, $layout = 'default', $module = null){
        list($extension)    = explode('.', (string) $context);

        if(($extension != 'module' && $extension != 'modules') || !$this -> hasProduct($article, $params)){
            return null;
        }

        if(!(int) HikashopHelper::options($params) -> get('purchase_show', 1)){
            return null;
        }

        return $this -> _getViewHtml('com_tz_portfolio.article', $article, $params, 'default');
    }

    /**
     * Whether a product is chosen for the article and HikaShop can show it.
     */
    protected function hasProduct($article, $params){
        if(!is_object($article) || empty($article -> id)){
            return false;
        }

        $options    = HikashopHelper::options($params, isset($article -> attribs) && is_string($article -> attribs)
            ? $article -> attribs : null);

        return HikashopHelper::productId($options -> get('purchase_choose_product', 0)) > 0 && HikashopHelper::available();
    }

    // The add-on keeps nothing of its own: the product is an option of the article
    public function onContentAfterSave($context, $data, $isnew){}

    public function onContentAfterDelete($context, $table){}
}
