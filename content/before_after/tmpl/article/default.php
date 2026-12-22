<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: https://tzportfolio.com

# Technical Support:  https://github.com/templaza/tzportfolio-addons/issues

-------------------------------------------------------------------------*/

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Before_after\Extension\SafeContent;

if (!$this->pairs) {
    return;
}

$img = static function (string $image, string $alt, string $class): string {
    $data = SafeContent::imageData($image);

    return '<img class="' . $class . '" src="' . SafeContent::escape($data['src']) . '" alt="' . SafeContent::escape($alt) . '"'
        . ($data['width'] && $data['height'] ? ' width="' . $data['width'] . '" height="' . $data['height'] . '"' : '')
        . ' loading="lazy" decoding="async" draggable="false">';
};
?>
<div class="tz-beforeafter tz-beforeafter--cols-<?php echo $this->columns; ?>">
    <?php foreach ($this->pairs as $pair) {
        $before = $pair['before_label'] !== '' ? $pair['before_label'] : Text::_('PLG_CONTENT_BEFORE_AFTER_BEFORE');
        $after  = $pair['after_label'] !== '' ? $pair['after_label'] : Text::_('PLG_CONTENT_BEFORE_AFTER_AFTER');
        $name   = $pair['caption'] !== '' ? $pair['caption'] . ': ' : '';
    ?>
    <figure class="tz-beforeafter__item">
        <div class="tz-beforeafter__frame<?php echo $this->vertical ? ' is-vertical' : ''; ?>" style="--tz-beforeafter-pos:<?php echo $pair['start']; ?>%">
            <?php echo $img($pair['after'], $name . $after, 'tz-beforeafter__after'); ?>
            <?php echo $img($pair['before'], $name . $before, 'tz-beforeafter__before'); ?>
            <?php if ($this->labels) { ?>
            <span class="tz-beforeafter__tag tz-beforeafter__tag--before" aria-hidden="true"><?php echo SafeContent::escape($before); ?></span>
            <span class="tz-beforeafter__tag tz-beforeafter__tag--after" aria-hidden="true"><?php echo SafeContent::escape($after); ?></span>
            <?php } ?>
            <input type="range" class="tz-beforeafter__range" min="0" max="100" step="1" value="<?php echo $pair['start']; ?>"
                   aria-label="<?php echo SafeContent::escape($name . Text::sprintf('PLG_CONTENT_BEFORE_AFTER_SLIDER', $before, $after)); ?>"<?php
                   echo $this->vertical ? ' aria-orientation="vertical"' : ''; ?>>
            <span class="tz-beforeafter__line" aria-hidden="true"><span class="tz-beforeafter__handle">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="m9 7-5 5 5 5M15 7l5 5-5 5"/></svg>
            </span></span>
        </div>
        <?php if ($pair['caption'] !== '') { ?>
        <figcaption class="tz-beforeafter__caption"><?php echo SafeContent::escape($pair['caption']); ?></figcaption>
        <?php } ?>
    </figure>
    <?php } ?>
</div>
