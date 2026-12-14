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

if($this -> type == 'disqus'): ?>
<div class="TzPortfolioCommentCount tp-comment-count muted">
    <?php // Disqus replaces the text with the number and its own label ?>
    <span class="disqus-comment-count"
          data-disqus-identifier="<?php echo htmlspecialchars($this -> identifier, ENT_QUOTES, 'UTF-8'); ?>"
          data-disqus-url="<?php echo htmlspecialchars($this -> url, ENT_QUOTES, 'UTF-8'); ?>"></span>
</div>
<?php elseif($this -> count !== null): ?>
<div class="TzPortfolioCommentCount tp-comment-count muted">
    <?php echo htmlspecialchars(Text::_('PLG_CONTENT_COMMENT_COUNT'), ENT_QUOTES, 'UTF-8'); ?>
    <span><?php echo (int) $this -> count; ?></span>
</div>
<?php endif;
