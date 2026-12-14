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

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

if(!$this -> locked){
    return;
}

$esc    = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$message    = $this -> message !== '' ? $this -> message : Text::_('TP_ADDON_CONTENT_PASSWORD_DEFAULT_MESSAGE');
?>
<div class="ado-ct-password">
    <p class="ado-ct-password__message"><?php echo nl2br($esc($message), false); ?></p>
    <form action="<?php echo $esc($this -> action); ?>" method="post" class="ado-ct-password__form">
        <label class="visually-hidden" for="<?php echo $esc($this -> fieldId); ?>"><?php echo $esc(Text::_('PLG_CONTENT_PASSWORD_TITLE')); ?></label>
        <div class="input-group">
            <input type="password" name="password" id="<?php echo $esc($this -> fieldId); ?>" class="form-control"
                   required autocomplete="off"
                   placeholder="<?php echo $esc(Text::_('TP_ADDON_CONTENT_PASSWORD_INSERT_PASSWORD')); ?>"/>
            <button type="submit" class="btn btn-primary"><?php echo $esc(Text::_('TP_ADDON_CONTENT_PASSWORD_VIEW')); ?></button>
        </div>
        <input type="hidden" name="id" value="<?php echo (int) $this -> item -> id; ?>"/>
        <input type="hidden" name="return" value="<?php echo $esc($this -> return); ?>"/>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
