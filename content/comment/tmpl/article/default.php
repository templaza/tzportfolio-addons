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

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

if($this -> type === ''){
    return;
}
?>
<div class="tz_portfolio_plus_comment tp-comment">
    <?php if($this -> type == 'disqus'): ?>
    <div id="disqus_thread"></div>
    <noscript><?php echo htmlspecialchars(Text::_('PLG_CONTENT_COMMENT_NOSCRIPT'), ENT_QUOTES, 'UTF-8'); ?></noscript>
    <?php elseif($this -> comments !== null):
        // The HTML of the comment extension
        echo $this -> comments;
    elseif(Factory::getApplication() -> getIdentity() -> authorise('core.admin')): ?>
    <div class="tz_comment_notice alert alert-warning"><?php echo htmlspecialchars(Text::sprintf('PLG_CONTENT_COMMENT_NOTICE',
        Text::_($this -> type == 'jcomment' ? 'PLG_CONTENT_COMMENT_JCOMMENT' : 'PLG_CONTENT_COMMENT_KOMENTO')), ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
</div>
