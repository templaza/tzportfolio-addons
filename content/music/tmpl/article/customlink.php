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

if(!$this -> links){
    return;
}

$esc    = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<details class="tz-music-links">
    <summary class="btn btn-danger music-button"><?php echo $esc(Text::_('TZ_ADDON_MUSIC_BUTTON_BUY_NOW')); ?></summary>
    <ul class="tz-music-links__list music-list-buy-now">
        <?php foreach($this -> links as $link){
            $external   = (bool) preg_match('#^https?://#i', $link['link']); ?>
        <li><a class="music-link" href="<?php echo $esc($link['link']); ?>"<?php
            echo $external ? ' target="_blank" rel="noopener"' : ''; ?>><?php echo $esc($link['title']); ?></a></li>
        <?php } ?>
    </ul>
</details>
