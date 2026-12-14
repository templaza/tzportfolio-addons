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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Checkout_bridge_hikashop\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

/**
 * Reads a product of HikaShop for the add-on. Everything that calls HikaShop is in this class.
 */
class HikashopHelper
{
    /** @var array The products read in this request */
    protected static $products  = array();

    /**
     * Loads HikaShop.
     *
     * @return  boolean  False when HikaShop is not installed or is turned off
     */
    public static function available(){
        if(function_exists('hikashop_get')){
            return true;
        }

        $file   = JPATH_ADMINISTRATOR . '/components/com_hikashop/helpers/helper.php';

        if(!is_file($file) || !ComponentHelper::isEnabled('com_hikashop')){
            return false;
        }

        if(!defined('DS')){
            define('DS', DIRECTORY_SEPARATOR);
        }

        include_once $file;

        return function_exists('hikashop_get');
    }

    /**
     * The options of the add-on with other options on top.
     *
     * @param   mixed  ...$layers  Registry objects or JSON strings; other values are skipped
     *
     * @return  Registry
     */
    public static function options(...$layers){
        $addon      = AddonHelper::getPlugin('content', 'checkout_bridge_hikashop');
        $options    = new Registry(is_object($addon) && isset($addon -> params)
            ? ($addon -> params instanceof Registry ? $addon -> params -> toArray() : $addon -> params) : null);

        foreach($layers as $layer){
            if(is_string($layer) && $layer !== ''){
                $layer  = new Registry($layer);
            }
            if($layer instanceof Registry){
                $options -> merge($layer);
            }
        }

        return $options;
    }

    /**
     * The id of the product chosen for an article.
     *
     * @return  integer
     */
    public static function productId($value){
        if(is_array($value)){
            $value  = reset($value);
        }

        return is_scalar($value) && preg_match('/^\d{1,10}$/D', trim((string) $value)) ? (int) $value : 0;
    }

    /**
     * A published product with its prices.
     *
     * @param   integer  $id     The id of the product
     * @param   boolean  $brand  Also read the brand of the product
     *
     * @return  object|null  product (with prices and discount), currencyHelper, brand (name, link)
     */
    public static function product($id, $brand = false){
        $id     = (int) $id;
        $key    = $id . ':' . (int) $brand;

        if(array_key_exists($key, self::$products)){
            return self::$products[$key];
        }

        self::$products[$key]   = null;

        if($id < 1 || !self::available()){
            return null;
        }

        try{
            $db     = Factory::getContainer() -> get(DatabaseInterface::class);
            $query  = $db -> getQuery(true)
                -> select('product.*')
                -> select($db -> quoteName(array('product_category.product_category_id', 'product_category.category_id',
                    'product_category.ordering')))
                -> from($db -> quoteName('#__hikashop_product', 'product'))
                -> join('LEFT', $db -> quoteName('#__hikashop_product_category', 'product_category')
                    . ' ON ' . $db -> quoteName('product.product_id') . ' = ' . $db -> quoteName('product_category.product_id'))
                -> where($db -> quoteName('product.product_id') . ' = :id')
                -> where($db -> quoteName('product.product_published') . ' = 1')
                -> bind(':id', $id, ParameterType::INTEGER);

            $product    = $db -> setQuery($query, 0, 1) -> loadObject();

            if(!$product){
                return null;
            }

            $config         = hikashop_config();
            $currencyClass  = hikashop_get('class.currency');
            $currencyId     = hikashop_getCurrency();
            $ids            = array($id);

            $currencyClass -> getPrices($product, $ids, $currencyId, (int) $config -> get('main_currency', 1),
                hikashop_getZone(null), (int) $config -> get('discount_before_tax', 0));

            $result = (object) array('product' => $product, 'currencyHelper' => $currencyClass, 'brand' => null);

            if($brand && !empty($product -> product_manufacturer_id)){
                $categoryClass  = hikashop_get('class.category');
                $manufacturer   = $categoryClass -> get($product -> product_manufacturer_id);

                if($manufacturer && !empty($manufacturer -> category_published)){
                    $menuClass  = hikashop_get('class.menus');
                    $itemId     = $menuClass -> loadAMenuItemId('manufacturer', 'listing');

                    if(empty($itemId)){
                        $itemId = $menuClass -> loadAMenuItemId('', '');
                    }

                    $categoryClass -> addAlias($manufacturer);

                    $result -> brand    = (object) array(
                        'name'  => (string) $manufacturer -> category_name,
                        'link'  => (string) hikashop_contentLink('category&task=listing&cid=' . (int) $manufacturer -> category_id
                            . '&name=' . $manufacturer -> alias . '&Itemid=' . (int) $itemId, $manufacturer),
                    );
                }
            }

            self::$products[$key]   = $result;
        }catch(\Throwable $e){
            // A shop that cannot be read must not break the page of the article
            self::$products[$key]   = null;
        }

        return self::$products[$key];
    }

    /**
     * A size of the product as text, or an empty string when the size is zero.
     *
     * @param   mixed   $value  The size
     * @param   string  $unit   The unit
     *
     * @return  string
     */
    public static function dimension($value, $unit){
        if(!is_numeric($value) || abs((float) $value) < 0.001){
            return '';
        }

        $text   = (string) $value;

        if(strpos($text, '.') !== false || strpos($text, ',') !== false){
            $text   = rtrim(rtrim($text, '0'), ',.');
        }

        return $text . ' ' . Text::_((string) $unit);
    }

    /**
     * What to say about the stock.
     *
     * @param   mixed  $quantity  The quantity of the product: -1 is no limit
     *
     * @return  string
     */
    public static function stock($quantity){
        $quantity   = (int) $quantity;

        if($quantity > 0){
            return ($quantity == 1 && Text::_('X_ITEM_IN_STOCK') != 'X_ITEM_IN_STOCK')
                ? Text::sprintf('X_ITEM_IN_STOCK', $quantity) : Text::sprintf('X_ITEMS_IN_STOCK', $quantity);
        }

        return $quantity === 0 ? Text::_('NO_STOCK') : Text::_('UNLIMITED');
    }

    /**
     * A price with or without tax, as the option asks.
     *
     * @param   object   $currency    The currency class of HikaShop
     * @param   mixed    $withTax     The price with tax
     * @param   mixed    $withoutTax  The price without tax
     * @param   integer  $currencyId  The currency of the price
     * @param   integer  $mode        0 without tax, 1 with tax, 2 both
     *
     * @return  string
     */
    public static function price($currency, $withTax, $withoutTax, $currencyId, $mode){
        $text   = '';

        if($mode){
            $text  .= $currency -> format($withTax, $currencyId);
        }
        if($mode == 2){
            $text  .= Text::_('PRICE_BEFORE_TAX');
        }
        if($mode == 2 || !$mode){
            $text  .= $currency -> format($withoutTax, $currencyId);
        }
        if($mode == 2){
            $text  .= Text::_('PRICE_AFTER_TAX');
        }

        return $text;
    }
}
