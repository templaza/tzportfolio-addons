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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper\TeamHelper;
?>
<div class="tz-team tz-team--page">
    <?php if ($this->heading !== '') { ?>
    <h1 class="tz-team__title"><?php echo SafeContent::escape($this->heading); ?></h1>
    <?php } ?>
    <?php if (!$this->people) { ?>
    <p><?php echo Text::_('PLG_CONTENT_TEAM_CREDITS_NOBODY'); ?></p>
    <?php } ?>
    <ul class="tz-team__grid tz-team__grid--<?php echo $this->columns; ?>">
        <?php foreach ($this->people as $person) {
            $count = $this->projects[$person->id] ?? 0; ?>
        <li class="tz-team__card">
            <?php echo TeamHelper::photo($person, 400); ?>
            <h2 class="tz-team__name"><a class="tz-team__link" href="<?php echo SafeContent::escape(TeamHelper::personUrl($person)); ?>"><?php echo SafeContent::escape($person->name); ?></a></h2>
            <?php if ($person->job !== '') { ?>
            <div class="tz-team__job"><?php echo SafeContent::escape($person->job); ?></div>
            <?php } ?>
            <?php if ($count) { ?>
            <div class="tz-team__count"><?php echo Text::plural('PLG_CONTENT_TEAM_CREDITS_N_PROJECTS', $count); ?></div>
            <?php } ?>
        </li>
        <?php } ?>
    </ul>
</div>
