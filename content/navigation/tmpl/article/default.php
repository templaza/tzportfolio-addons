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

if(!$this -> row){
    return;
}

$row    = $this -> row;
$rtl    = Factory::getApplication() -> getLanguage() -> isRtl();
$esc    = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8', false);
};
?>
<nav class="tp-article-navigation" aria-label="<?php echo $esc(Text::_('PLG_CONTENT_NAVIGATION_TITLE')); ?>">
    <ul class="pager music-pager">
        <?php if($row -> prev !== ''): ?>
        <li class="previous">
            <a href="<?php echo $esc($row -> prev); ?>" rel="prev">
                <span aria-hidden="true"><?php echo $rtl ? '&rarr;' : '&larr;'; ?></span>
                <?php echo htmlspecialchars((string) $row -> prev_label, ENT_QUOTES, 'UTF-8'); ?>
            </a>
        </li>
        <?php endif; ?>
        <?php if($row -> next !== ''): ?>
        <li class="next">
            <a href="<?php echo $esc($row -> next); ?>" rel="next">
                <?php echo htmlspecialchars((string) $row -> next_label, ENT_QUOTES, 'UTF-8'); ?>
                <span aria-hidden="true"><?php echo $rtl ? '&larr;' : '&rarr;'; ?></span>
            </a>
        </li>
        <?php endif; ?>
    </ul>
</nav>
