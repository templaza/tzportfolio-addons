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

$esc        = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$id         = $this -> getSearchId();
$name       = $this -> getSearchName();
$title      = (string) $this -> getTitle();
$showLabel  = (bool) (int) $this -> params -> get('show_label', 1);

if(!$slider){
    $select = function($options, $selected, $suffix, $first) use ($esc, $id, $name, $title){
        $html   = '<select name="' . $esc($name) . '" id="' . $esc($id . '_' . $suffix) . '" class="form-select" aria-label="'
            . $esc($title . ': ' . Text::_($first)) . '">'
            . '<option value="">' . $esc(Text::_($first)) . '</option>';

        foreach($options as $option){
            $html  .= '<option value="' . $esc($option) . '"' . ($selected !== null && (float) $selected == (float) $option ? ' selected' : '')
                . '>' . $esc($this -> format($option)) . '</option>';
        }

        return $html . '</select>';
    };
    ?>
<div class="tz-pricing-search tz-pricing-search--lists" role="group" aria-label="<?php echo $esc($title); ?>">
    <?php if($showLabel){ ?>
    <span class="form-label group-label"><?php echo $esc($title); ?></span>
    <?php } ?>
    <div class="tz-pricing-search__lists">
        <?php echo $select($options_min, $value_min, 'min', 'PLG_EXTRAFIELDS_PRICING_SELECT_VALUE_MIN'); ?>
        <?php echo $select($options_max, $value_max, 'max', 'PLG_EXTRAFIELDS_PRICING_SELECT_VALUE_MAX'); ?>
    </div>
</div>
    <?php
    return;
}

if($high <= $low){
    return;
}

list($point, $thousands)    = $this -> separators();

$decimals   = $this -> decimals();
$step       = $decimals > 0 ? pow(10, -$decimals) : 1;
$format     = array(
    'decimals'  => $decimals,
    'point'     => $point,
    'thousands' => $thousands,
    'symbol'    => (string) $this -> params -> get('symbol_text', ''),
    'before'    => $this -> params -> get('symbol_placement', 'before') == 'before',
);
?>
<div class="tz-pricing-search tz-pricing-search--range pricing-addon" role="group" aria-label="<?php echo $esc($title); ?>"
     data-tz-pricing="<?php echo $esc(json_encode($format, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)); ?>">
    <div class="tz-pricing-search__head">
        <?php if($showLabel){ ?>
        <span class="form-label group-label"><?php echo $esc($title); ?></span>
        <?php } ?>
        <output class="tz-pricing-search__amount pricing_amount" for="<?php echo $esc($id . '_min ' . $id . '_max'); ?>"><?php
            echo $esc($this -> format($value_min) . ' - ' . $this -> format($value_max)); ?></output>
    </div>
    <div class="tz-pricing-search__track">
        <input type="range" class="tz-pricing-search__input tz-pricing-search__input--min min_value" id="<?php echo $esc($id . '_min'); ?>"
               name="<?php echo $esc($name); ?>" min="<?php echo $esc($low); ?>" max="<?php echo $esc($high); ?>"
               step="<?php echo $esc($step); ?>" value="<?php echo $esc($value_min); ?>"
               aria-label="<?php echo $esc($title . ': ' . Text::_('PLG_EXTRAFIELDS_PRICING_MIN_VALUE_LABEL')); ?>">
        <input type="range" class="tz-pricing-search__input tz-pricing-search__input--max max_value" id="<?php echo $esc($id . '_max'); ?>"
               name="<?php echo $esc($name); ?>" min="<?php echo $esc($low); ?>" max="<?php echo $esc($high); ?>"
               step="<?php echo $esc($step); ?>" value="<?php echo $esc($value_max); ?>"
               aria-label="<?php echo $esc($title . ': ' . Text::_('PLG_EXTRAFIELDS_PRICING_MAX_VALUE_LABEL')); ?>">
    </div>
</div>
