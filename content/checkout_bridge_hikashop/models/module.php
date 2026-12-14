<?php
/*------------------------------------------------------------------------

# Checkout Bridge Hikashop Add-On

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2011-2017 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

class PlgTZ_Portfolio_PlusContentCheckout_Bridge_HikashopModelModule
{
    public static function getProduct($idProduct = '', $params = '')
    {
        if ($idProduct) {
            if (!function_exists('hikashop_table') && !include_once(rtrim(JPATH_ADMINISTRATOR, DS) . DS . 'components' . DS . 'com_hikashop' . DS . 'helpers' . DS . 'helper.php')) {
                echo 'HikaShop is required';
                return;
            }
            $query = 'SELECT product.*, product_category.product_category_id, product_category.category_id, product_category.ordering ' .
                ' FROM #__hikashop_product AS product ' .
                ' LEFT JOIN #__hikashop_product_category AS product_category ON product.product_id = product_category.product_id ' .
                ' WHERE product.product_id = ' . $idProduct . '';
            $database = JFactory::getDBO();
            $database->setQuery($query, 0, 1);
            $element = $database->loadObject();
            $config =& hikashop_config();
            $zone_id = hikashop_getZone(null);
            $discount_before_tax = (int)$config->get('discount_before_tax', 0);
            $main_currency = (int)$config->get('main_currency', 1);
            $element->config = $config;
            $currencyClass = hikashop_get('class.currency');
            $element->currencyHelper = $currencyClass;
            $currency_id = hikashop_getCurrency();
            $null = null;
            $currencies = $currencyClass->getCurrencies($currency_id, $null);
            $currency = $currencies[$currency_id];
            unset($currencies);
            $element->currency = $currency;
            $ids = array();
            $ids[0] = $idProduct;
            $currencyClass->getPrices($element, $ids, $currency_id, $main_currency, $zone_id, $discount_before_tax);
            if ($params->get('show_brand') && !empty($element->product_manufacturer_id)) {
                $categoryClass = hikashop_get('class.category');
                $manufacturer = $categoryClass->get($element->product_manufacturer_id);
                if ($manufacturer->category_published) {
                    $menuClass = hikashop_get('class.menus');
                    $Itemid = $menuClass->loadAMenuItemId('manufacturer', 'listing');
                    if (empty($Itemid)) {
                        $Itemid = $menuClass->loadAMenuItemId('', '');
                    }
                    $categoryClass->addAlias($manufacturer);
                    $element->manufacturer_name = $manufacturer->category_name;
                    $element->manufacturer_link = hikashop_contentLink('category&task=listing&cid=' . $manufacturer->category_id . '&name=' . $manufacturer->alias . '&Itemid=' . $Itemid, $manufacturer);
                }
            }
            return $element;
        }
    }
}