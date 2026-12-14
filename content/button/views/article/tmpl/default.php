<?php
/*------------------------------------------------------------------------

# Button Addon

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2021 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;
if(isset($this -> items) && $this -> items && $this->params->get('mt_button_show',1)){
    foreach($this -> items as $_item){
        $item       =   $_item -> value;
        $class      =   (isset($item->custom_class) && $item->custom_class) ? ' '.$item->custom_class : '';
        if (isset($item->button_items) && is_object($item->button_items)) :
            $class  .=  (isset($item->alignment) && $item->alignment) ? ' '.$item->alignment : '';
            ?>
            <div class="tzportfolio-addon-button<?php echo $class; ?>">
                <?php foreach ($item->button_items as $key => $button_item) : ?>
                    <div id="<?php echo 'button-addon-'.$key; ?>">
                        <?php
                        //Button options
                        $btn_text   = (isset($button_item->button_text) && trim($button_item->button_text)) ? $button_item->button_text : '';
                        $attribs    = (isset($button_item->button_url) && $button_item->button_url) ? ' href="' . $button_item->button_url . '"' : '';
                        $attribs    .= (isset($button_item->extra_attr) && $button_item->extra_attr) ? ' ' . $button_item->extra_attr : '';
                        $class_btn = (isset($button_item->button_class) && $button_item->button_class) ? $button_item->button_class : '';
                        $output = '<a' . $attribs . ' class="btn tz-btn '.$class_btn.'">' . $btn_text . '</a>';
                        echo $output;
                        ?>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php
        endif;
    }
}