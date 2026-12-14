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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Checkout_bridge_hikashop\Administrator\Field;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Checkout_bridge_hikashop\Site\Helper\HikashopHelper;

/**
 * Chooses a product of HikaShop with the product box of HikaShop.
 */
class SelectproductField extends FormField
{
    protected $type = 'Selectproduct';

    protected function getInput(){
        $value  = HikashopHelper::productId($this -> value);
        $name   = htmlspecialchars($this -> name, ENT_QUOTES, 'UTF-8');

        // Without HikaShop the chosen product is kept as it is
        if(!HikashopHelper::available() || !class_exists('hikashopNameboxType')){
            return '<input type="hidden" name="' . $name . '" id="' . htmlspecialchars($this -> id, ENT_QUOTES, 'UTF-8')
                . '" value="' . ($value ?: '') . '">'
                . '<div class="alert alert-warning mb-0">' . Text::_('PLG_CONTENT_PURCHASE_HIKASHOP_REQUIRED') . '</div>';
        }

        try{
            return hikashop_get('type.namebox') -> display(
                $this -> name,
                $value ?: '',
                \hikashopNameboxType::NAMEBOX_SINGLE,
                'product',
                array(
                    'delete'        => true,
                    'default_text'  => '<em>' . Text::_('HIKA_NONE') . '</em>',
                )
            );
        }catch(\Throwable $e){
            return '<input type="hidden" name="' . $name . '" value="' . ($value ?: '') . '">'
                . '<div class="alert alert-warning mb-0">' . Text::_('PLG_CONTENT_PURCHASE_HIKASHOP_REQUIRED') . '</div>';
        }
    }
}
