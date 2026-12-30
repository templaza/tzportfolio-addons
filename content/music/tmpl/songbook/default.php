<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper;
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$esc    = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<div class="tz-songbook">
    <?php if($this -> heading !== ''){ ?>
    <div class="page-header">
        <h1><?php echo $esc($this -> heading); ?></h1>
    </div>
    <?php } ?>
    <?php if($this -> text !== ''){ ?>
    <p class="tz-songbook__text"><?php echo nl2br($esc($this -> text)); ?></p>
    <?php } ?>
    <?php
    if($this -> tracks){
        // The player of the article page
        require COM_TZ_PORTFOLIO_ADDON_PATH . '/content/music/tmpl/article/default.php';
    }else{ ?>
    <p><?php echo Text::_('PLG_CONTENT_MUSIC_SONGBOOK_EMPTY'); ?></p>
    <?php } ?>
</div>
