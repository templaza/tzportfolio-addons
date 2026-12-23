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

$heading = $this->heading !== '' ? $this->heading : Text::_('PLG_CONTENT_TEAM_CREDITS_HEADING');
$name    = static fn($person) => $person->link !== ''
    ? '<a class="tz-team__link" href="' . SafeContent::escape($person->link) . '">' . SafeContent::escape($person->name) . '</a>'
    : SafeContent::escape($person->name);
?>
<section class="tz-team tz-team--<?php echo $this->style; ?>" aria-label="<?php echo SafeContent::escape($heading); ?>">
    <div class="tz-team__heading" role="heading" aria-level="2"><?php echo SafeContent::escape($heading); ?></div>
    <?php if ($this->style === 'list') { ?>
    <dl class="tz-team__roles">
        <?php foreach ($this->credits as $credit) { ?>
        <div class="tz-team__role">
            <dt><?php echo SafeContent::escape($credit->role !== '' ? $credit->role : Text::_('PLG_CONTENT_TEAM_CREDITS_WITH')); ?></dt>
            <?php foreach ($credit->people as $person) { ?>
            <dd><?php echo $name($person); ?></dd>
            <?php } ?>
        </div>
        <?php } ?>
    </dl>
    <?php } else { ?>
    <ul class="tz-team__people">
        <?php foreach (TeamHelper::byPerson($this->credits) as $person) { ?>
        <li class="tz-team__person">
            <?php echo TeamHelper::photo($person, 56); ?>
            <span class="tz-team__who">
                <span class="tz-team__name"><?php echo $name($person); ?></span>
                <?php if ($person->roles !== '') { ?>
                <span class="tz-team__job"><?php echo SafeContent::escape($person->roles); ?></span>
                <?php } ?>
            </span>
        </li>
        <?php } ?>
    </ul>
    <?php } ?>
</section>
