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

use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ViewHelper;

/**
 * @var  object[]  $projects
 * @var  object    $options
 */
$heading = $options->heading;
$style   = '--tz-builder-columns:' . $options->columns . ';--tz-builder-columns-tablet:' . $options->columns_tablet
    . ';--tz-builder-columns-phone:' . $options->columns_phone . ';--tz-builder-gap:' . $options->gap . 'px';
?>
<ul class="tz-builder tz-builder--<?php echo $options->layout; ?> tz-builder--ratio-<?php echo $options->ratio; ?>" style="<?php echo $style; ?>">
    <?php foreach ($projects as $project) { ?>
    <li class="tz-builder__item">
        <div class="tz-builder__media"><?php echo ViewHelper::image($project, $options->columns > 1 ? 'medium' : 'large'); ?></div>
        <div class="tz-builder__body">
            <?php if ($options->show_category || $options->show_date) { ?>
            <div class="tz-builder__meta">
                <?php if ($options->show_category) { ?><span><?php echo ViewHelper::escape($project->category); ?></span><?php } ?>
                <?php if ($options->show_date) { ?><?php echo ViewHelper::date($project); ?><?php } ?>
            </div>
            <?php } ?>
            <<?php echo $heading; ?> class="tz-builder__title"><a class="tz-builder__link" href="<?php echo ViewHelper::escape($project->link); ?>"><?php echo ViewHelper::escape($project->title); ?></a></<?php echo $heading; ?>>
            <?php if ($options->show_intro && ($intro = ViewHelper::intro($project, $options->intro_words)) !== '') { ?>
            <p class="tz-builder__intro"><?php echo ViewHelper::escape($intro); ?></p>
            <?php } ?>
            <?php if ($project->fields) { ?>
            <dl class="tz-builder__fields">
                <?php foreach ($project->fields as $field) { ?>
                <div><dt><?php echo ViewHelper::escape($field->title); ?></dt><dd><?php echo $field->value; ?></dd></div>
                <?php } ?>
            </dl>
            <?php } ?>
            <?php if ($options->button !== '') { ?>
            <span class="tz-builder__more" aria-hidden="true"><?php echo ViewHelper::escape($options->button); ?></span>
            <?php } ?>
        </div>
    </li>
    <?php } ?>
</ul>
