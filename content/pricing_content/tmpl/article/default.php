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

use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Pricing_content\Extension\SafeContent;

if(!$this -> data){
    return;
}

$data       = $this -> data;
$class      = trim('pricing-content-container ' . $data['custom_class']);

// Bootstrap grid: 12 columns
$column     = 'col-' . (12 / $data['column']) . ' col-sm-' . (12 / $data['column_sm'])
    . ' col-md-' . (12 / $data['column_md']) . ' col-lg-' . (12 / $data['column_lg']);

// The parts of a box, in the order shown: value, element, class
$parts      = array(
    array('title', 'title_element', 'tz-pricing-content-title'),
    array('meta_text', 'meta_element', 'tz-pricing-content-meta'),
    array('price', 'price_element', 'tz-pricing-content-price'),
    array('price_meta', 'price_meta_element', 'tz-pricing-content-price-meta'),
);
?>
<div id="<?php echo SafeContent::escape($this -> blockId); ?>" class="<?php echo SafeContent::escape($class); ?>">
    <div class="row gx-4">
        <?php foreach($data['prices'] as $price): ?>
        <div class="<?php echo $column; ?>">
            <div class="pricing-content">
                <?php foreach($parts as $part):
                    if($price[$part[0]] === ''){
                        continue;
                    }
                    $element    = $price[$part[1]];
                ?>
                <<?php echo $element; ?> class="<?php echo $part[2]; ?>"><?php echo SafeContent::escape($price[$part[0]]); ?></<?php echo $element; ?>>
                <?php endforeach; ?>
                <?php if($price['description'] !== ''): ?>
                <div class="tz-pricing-content-description"><?php echo nl2br(SafeContent::escape($price['description']), false); ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
