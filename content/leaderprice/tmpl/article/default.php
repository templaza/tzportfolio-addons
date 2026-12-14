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

use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leaderprice\Extension\SafeContent;

if(!$this -> data){
    return;
}

$data       = $this -> data;
$heading    = $data['title_element'];
$class      = trim('tz-leaderprice tz-leaderprice--' . $data['card_style'] . ' ' . $data['custom_class']);
?>
<div id="<?php echo SafeContent::escape($this -> blockId); ?>" class="<?php echo SafeContent::escape($class); ?>">
    <?php if($data['title'] !== ''): ?>
    <<?php echo $heading; ?> class="tz-leaderprice-title"><?php echo SafeContent::escape($data['title']); ?></<?php echo $heading; ?>>
    <?php endif; ?>
    <ul class="tz-leaderprice__list">
        <?php foreach($data['leader_items'] as $item): ?>
        <li class="tz-leaderprice__item">
            <span class="tz-leader-title"><?php echo SafeContent::escape($item['title']); ?></span>
            <span class="tz-leaderprice__dots" aria-hidden="true"></span>
            <span class="tz-leader-price"><?php echo SafeContent::escape($item['price']); ?></span>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
