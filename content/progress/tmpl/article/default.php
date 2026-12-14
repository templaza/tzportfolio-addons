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

use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Progress\Extension\SafeContent;

if(!$this -> data){
    return;
}

$data       = $this -> data;
$heading    = $data['title_element'];
$class      = trim('tz-progress ' . $data['custom_class']);

// Bootstrap grid: 12 columns
$column     = 'col-' . (12 / $data['column']) . ' col-sm-' . (12 / $data['column_sm'])
    . ' col-md-' . (12 / $data['column_md']) . ' col-lg-' . (12 / $data['column_lg']);
?>
<div id="<?php echo SafeContent::escape($this -> blockId); ?>" class="<?php echo SafeContent::escape($class); ?>">
    <?php if($data['title'] !== ''): ?>
    <<?php echo $heading; ?> class="tz-progress-title"><?php echo SafeContent::escape($data['title']); ?></<?php echo $heading; ?>>
    <?php endif; ?>
    <div class="row">
        <?php foreach($data['progress_items'] as $item): ?>
        <div class="<?php echo $column; ?>">
            <div class="tz-progress__head">
                <span class="progress-title"><?php echo SafeContent::escape($item['title']); ?></span>
                <span class="tz-progress-value"><?php echo (int) $item['value']; ?>%</span>
            </div>
            <div class="progress mb-3" role="progressbar" aria-label="<?php echo SafeContent::escape($item['title']); ?>"
                 aria-valuenow="<?php echo (int) $item['value']; ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar<?php echo $item['background_color'] !== '' ? ' ' . $item['background_color'] : ''; ?>"
                     style="width: <?php echo (int) $item['value']; ?>%"></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
