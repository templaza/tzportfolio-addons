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

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Checkout_bridge_hikashop\Site\Helper\HikashopHelper;

if(!$this -> offer || !$this -> options){
    return;
}

$options    = $this -> options;
$product    = $this -> offer -> product;
$brand      = $this -> offer -> brand;
$currency   = $this -> offer -> currencyHelper;
$taxMode    = (int) $options -> get('price_with_tax', 1);
$discount   = (int) $options -> get('show_discount', 1);
$original   = (bool) (int) $options -> get('show_original_price', 0);
$quantity   = (int) $product -> product_quantity;
$price      = !empty($product -> prices) && is_array($product -> prices) ? reset($product -> prices) : null;
$label      = trim((string) $options -> get('text_button', ''));
$label      = $label !== '' ? $label : Text::_('ADD_TO_CART');
$esc        = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

// The prices are formatted by HikaShop with the settings of the shop
?>
<div class="tpHikashopCheckout">
    <div class="tpHikashopInfo">
        <?php if((int) $options -> get('show_brand', 0) && $brand && $brand -> name !== ''){ ?>
        <div class="tz_manufacturer"><?php echo $esc(Text::_('MANUFACTURER')); ?>:
            <a href="<?php echo $esc($brand -> link); ?>"><?php echo $esc($brand -> name); ?></a>
        </div>
        <?php } ?>

        <?php if((int) $options -> get('show_dimension', 0)){
            foreach(array('width' => 'PRODUCT_WIDTH', 'length' => 'PRODUCT_LENGTH', 'height' => 'PRODUCT_HEIGHT') as $side => $key){
                $size   = HikashopHelper::dimension($product -> {'product_' . $side} ?? 0, $product -> product_dimension_unit ?? '');

                if($size !== ''){ ?>
        <div class="hikashop_product_<?php echo $side; ?>_main"><?php echo $esc(Text::_($key) . ': ' . $size); ?></div>
                <?php }
            }
        } ?>

        <?php if($price){
            if(!empty($product -> discount)){
                if($discount == 1){ ?>
        <div class="hikashop_product_discount"><?php
            echo Text::_('PRICE_DISCOUNT_START');
            if(abs((float) $product -> discount -> discount_flat_amount) >= 0.00001){
                echo $currency -> format(-1 * $product -> discount -> discount_flat_amount, $price -> price_currency_id);
            }elseif(abs((float) $product -> discount -> discount_percent_amount) >= 0.00001){
                echo $esc(-1 * $product -> discount -> discount_percent_amount) . '%';
            }
            echo Text::_('PRICE_DISCOUNT_END');
        ?></div>
                <?php }elseif($discount == 2){ ?>
        <div class="hikashop_product_price_before_discount"><?php
            echo Text::_('PRICE_DISCOUNT_START');
            echo HikashopHelper::price($currency, $price -> price_value_without_discount_with_tax ?? 0,
                $price -> price_value_without_discount ?? 0, $price -> price_currency_id, $taxMode);
            if($original && !empty($price -> price_orig_value_without_discount_with_tax)){
                echo Text::_('PRICE_BEFORE_ORIG');
                echo HikashopHelper::price($currency, $price -> price_orig_value_without_discount_with_tax,
                    $price -> price_orig_value_without_discount ?? 0, $price -> price_orig_currency_id, $taxMode);
                echo Text::_('PRICE_AFTER_ORIG');
            }
            echo Text::_('PRICE_DISCOUNT_END');
        ?></div>
                <?php }
            }

            $value  = $taxMode ? ($price -> price_value_with_tax ?? 0) : ($price -> price_value ?? 0);
            $round  = $currency -> getRounding($price -> price_currency_id, true); ?>
        <div class="tpHikashopPrice" data-price="<?php echo $esc(str_replace(',', '.', (string) $currency -> round($value, $round, 0, true))); ?>"><?php
            echo HikashopHelper::price($currency, $price -> price_value_with_tax ?? 0, $price -> price_value ?? 0,
                $price -> price_currency_id, $taxMode);
            if($original && !empty($price -> price_orig_value)){
                echo Text::_('PRICE_BEFORE_ORIG');
                echo HikashopHelper::price($currency, $price -> price_orig_value_with_tax ?? 0, $price -> price_orig_value,
                    $price -> price_orig_currency_id, $taxMode);
                echo Text::_('PRICE_AFTER_ORIG');
            }
        ?></div>
        <?php } ?>

        <?php if((int) $options -> get('show_stock', 0)){ ?>
        <div class="hikashop_product_stock_count<?php echo $quantity == 0 ? ' hikashop_product_no_stock' : ''; ?>"><?php
            echo $esc(HikashopHelper::stock($quantity)); ?></div>
        <?php } ?>
    </div>
    <div class="tpCell">
        <?php if($quantity == 0){ ?>
        <span class="btn btn-secondary disabled" aria-disabled="true"><?php echo $esc(Text::_('NO_STOCK')); ?></span>
        <?php }else{ ?>
        <a class="btn btn-primary" href="<?php echo $esc(hikashop_completeLink('product&task=updatecart&add=1&product_id=' . (int) $product -> product_id)); ?>"
           rel="nofollow"
           data-tz-hikashop-cart
           data-addToCart="<?php echo (int) $product -> product_id; ?>"
           data-addTo-div="hikashop_product_form"
           data-addTo-class="add_in_progress"><?php echo $esc($label); ?></a>
        <?php } ?>
    </div>
</div>
