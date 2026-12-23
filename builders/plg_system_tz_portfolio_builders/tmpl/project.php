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
 * @var  object  $project
 * @var  object  $options
 */
$heading = $options->heading;
$layout  = $options->show_image ? $options->layout : 'plain';
?>
<article class="tz-builder-one tz-builder-one--<?php echo $layout; ?> tz-builder--ratio-<?php echo $options->ratio; ?>">
    <?php if ($layout !== 'plain') { ?>
    <a class="tz-builder__media" href="<?php echo ViewHelper::escape($project->link); ?>" tabindex="-1" aria-hidden="true"><?php echo ViewHelper::image($project, 'large'); ?></a>
    <?php } ?>
    <div class="tz-builder__body">
        <?php if ($options->show_category || $options->show_date) { ?>
        <div class="tz-builder__meta">
            <?php if ($options->show_category) { ?><a href="<?php echo ViewHelper::escape($project->category_link); ?>"><?php echo ViewHelper::escape($project->category); ?></a><?php } ?>
            <?php if ($options->show_date) { ?><?php echo ViewHelper::date($project); ?><?php } ?>
        </div>
        <?php } ?>
        <?php if ($options->show_title) { ?>
        <<?php echo $heading; ?> class="tz-builder-one__title"><a class="tz-builder-one__link" href="<?php echo ViewHelper::escape($project->link); ?>"><?php echo ViewHelper::escape($project->title); ?></a></<?php echo $heading; ?>>
        <?php } ?>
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
        <a class="tz-builder-one__button" href="<?php echo ViewHelper::escape($project->link); ?>"><?php echo ViewHelper::escape($options->button); ?><span class="visually-hidden">: <?php echo ViewHelper::escape($project->title); ?></span></a>
        <?php } ?>
    </div>
</article>
