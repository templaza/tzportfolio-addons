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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\Helper\ShortlistHelper;
?>
<div class="tz-shortlist-page" data-tz-shared="<?php echo SafeContent::escape(implode(',', array_column($this->projects, 'id'))); ?>">
    <?php if ($this->heading !== '') { ?>
    <h1 class="tz-shortlist-page__title"><?php echo SafeContent::escape($this->heading); ?></h1>
    <?php } ?>
    <noscript><p><?php echo Text::_('PLG_CONTENT_SHORTLIST_NOSCRIPT'); ?></p></noscript>
    <div class="tz-shortlist-page__shared" data-tz-part="shared" hidden>
        <span><?php echo Text::_('PLG_CONTENT_SHORTLIST_SHARED'); ?></span>
        <button type="button" class="tz-shortlist-page__button" data-tz-do="keep"><?php echo Text::_('PLG_CONTENT_SHORTLIST_KEEP'); ?></button>
    </div>
    <div class="tz-shortlist-page__status" data-tz-part="status" role="status"></div>
    <div class="tz-shortlist-page__empty" data-tz-part="empty" hidden>
        <p><?php echo Text::_('PLG_CONTENT_SHORTLIST_EMPTY'); ?></p>
    </div>
    <ul class="tz-shortlist-page__list" data-tz-part="list"><?php echo ShortlistHelper::cards($this->projects); ?></ul>
    <div class="tz-shortlist-page__actions" data-tz-part="actions"<?php echo $this->projects ? '' : ' hidden'; ?>>
        <?php echo $this->form; ?>
        <button type="button" class="tz-shortlist-page__button" data-tz-do="copy"><?php echo Text::_('PLG_CONTENT_SHORTLIST_COPY'); ?></button>
        <button type="button" class="tz-shortlist-page__button" data-tz-do="clear"><?php echo Text::_('PLG_CONTENT_SHORTLIST_CLEAR'); ?></button>
    </div>
</div>
