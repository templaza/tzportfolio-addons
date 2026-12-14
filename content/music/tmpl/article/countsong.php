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

$count  = count($this -> songs);

// An article without songs shows no count
if(!$this -> item || empty($this -> item -> id) || !$count){
    return;
}
?>
<div class="music-num-song tz-music-count"><?php
    echo htmlspecialchars(Text::sprintf($count == 1 ? 'PLG_CONTENT_MUSIC_SONG_1' : 'PLG_CONTENT_MUSIC_SONG_N', $count), ENT_QUOTES, 'UTF-8');
?></div>
