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

if(!$this -> locked){
    return;
}

$message    = $this -> message !== '' ? $this -> message : Text::_('TP_ADDON_CONTENT_PASSWORD_DEFAULT_MESSAGE');
?>
<div class="ado-ct-password ado-ct-password--listing">
    <p class="ado-ct-password__message"><?php echo nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'), false); ?></p>
</div>
