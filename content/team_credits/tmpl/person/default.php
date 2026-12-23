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

$person = $this->person;
?>
<div class="tz-team tz-team--profile">
    <?php if ($this->team !== '') { ?>
    <a class="tz-team__back" href="<?php echo SafeContent::escape($this->team); ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m15 5-7 7 7 7"/></svg><?php echo Text::_('PLG_CONTENT_TEAM_CREDITS_BACK'); ?></a>
    <?php } ?>
    <header class="tz-team__profile">
        <?php echo TeamHelper::photo($person, 400); ?>
        <div>
            <h1 class="tz-team__title"><?php echo SafeContent::escape($person->name); ?></h1>
            <?php if ($person->job !== '') { ?>
            <div class="tz-team__job"><?php echo SafeContent::escape($person->job); ?></div>
            <?php } ?>
            <?php foreach (preg_split('/\n\s*\n/', $person->bio, -1, PREG_SPLIT_NO_EMPTY) as $text) { ?>
            <p class="tz-team__bio"><?php echo nl2br(SafeContent::escape(trim($text))); ?></p>
            <?php } ?>
            <?php if ($this->links) { ?>
            <ul class="tz-team__links">
                <?php foreach ($this->links as $link) { ?>
                <li><a class="tz-team__link" href="<?php echo SafeContent::escape($link); ?>" target="_blank" rel="noopener"><?php echo SafeContent::escape(SafeContent::linkName($link)); ?></a></li>
                <?php } ?>
            </ul>
            <?php } ?>
        </div>
    </header>
    <?php if ($this->projects) { ?>
    <h2 class="tz-team__heading"><?php echo Text::_('PLG_CONTENT_TEAM_CREDITS_PROJECTS'); ?></h2>
    <ul class="tz-team__grid tz-team__grid--3">
        <?php foreach ($this->projects as $project) { ?>
        <li class="tz-team__card tz-team__card--project">
            <?php if ($project->image !== '') { ?>
            <img class="tz-team__photo" src="<?php echo SafeContent::escape($project->image); ?>" alt="" width="400" height="300" loading="lazy">
            <?php } else { ?>
            <span class="tz-team__photo tz-team__initials" aria-hidden="true"><?php echo SafeContent::escape(SafeContent::initials($project->title)); ?></span>
            <?php } ?>
            <h3 class="tz-team__name"><a class="tz-team__link" href="<?php echo SafeContent::escape($project->link); ?>"><?php echo SafeContent::escape($project->title); ?></a></h3>
            <div class="tz-team__job"><?php echo SafeContent::escape($project->roles !== '' ? $project->roles : $project->category); ?></div>
        </li>
        <?php } ?>
    </ul>
    <?php } ?>
</div>
