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
    <div class="row gx-4 gy-4">
        <?php foreach($data['prices'] as $price):
            $featured   = !empty($price['featured']);
            // One feature per line of the description
            $features   = array_values(array_filter(array_map('trim', explode("\n", $price['description'])), 'strlen'));
        ?>
        <div class="<?php echo $column; ?>">
            <div class="pricing-content<?php echo $featured ? ' is-featured' : ''; ?>">
                <?php if($price['title'] !== '' || $price['meta_text'] !== ''): ?>
                <div class="tz-pricing-content-header">
                    <?php foreach(array_slice($parts, 0, 2) as $part):
                        if($price[$part[0]] === ''){
                            continue;
                        }
                        $element    = $price[$part[1]];
                    ?>
                    <<?php echo $element; ?> class="<?php echo $part[2]; ?>"><?php echo SafeContent::escape($price[$part[0]]); ?></<?php echo $element; ?>>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if($price['price'] !== '' || $price['price_meta'] !== ''): ?>
                <div class="tz-pricing-content-amount">
                    <?php foreach(array_slice($parts, 2) as $part):
                        if($price[$part[0]] === ''){
                            continue;
                        }
                        $element    = $price[$part[1]];
                    ?>
                    <<?php echo $element; ?> class="<?php echo $part[2]; ?>"><?php echo SafeContent::escape($price[$part[0]]); ?></<?php echo $element; ?>>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if($features): ?>
                <ul class="tz-pricing-content-description">
                    <?php foreach($features as $feature): ?>
                    <li><?php echo SafeContent::escape($feature); ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <?php if($price['button_text'] !== ''): ?>
                <a class="tz-pricing-content-button" href="<?php echo SafeContent::escape($price['button_link'] !== '' ? $price['button_link'] : '#'); ?>"><?php
                    echo SafeContent::escape($price['button_text']); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
