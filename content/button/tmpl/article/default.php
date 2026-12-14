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

use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Button\Extension\SafeContent;

if(!$this -> button){
    return;
}

$data   = $this -> button;
$class  = trim($data['custom_class'] . ' ' . $data['alignment']);
$index  = 0;
?>
<div class="tzportfolio-addon-button<?php echo $class !== '' ? ' ' . SafeContent::escape($class) : ''; ?>">
    <?php foreach($data['button_items'] as $button):
        $attribs    = SafeContent::attributes($button['extra_attr']);

        // The address and the classes are set by their own fields
        unset($attribs['href'], $attribs['class']);

        if($button['button_url'] !== ''){
            $attribs    = array('href' => $button['button_url']) + $attribs;
        }
        $attribs['class']   = trim('btn tz-btn ' . $button['button_class']);
    ?>
    <div id="<?php echo SafeContent::escape($this -> buttonId . '-' . $index++); ?>">
        <a<?php foreach($attribs as $name => $value){ echo ' ' . $name . '="' . SafeContent::escape($value) . '"'; } ?>><?php
            echo SafeContent::escape($button['button_text']); ?></a>
    </div>
    <?php endforeach; ?>
</div>
