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
?>
<div class="tp-social-share" role="group" aria-label="<?php echo htmlspecialchars(Text::_('PLG_CONTENT_SOCIAL_SHARE'), ENT_QUOTES, 'UTF-8'); ?>">
    <span class="tp-social-share__label"><?php echo htmlspecialchars(Text::_('PLG_CONTENT_SOCIAL_SHARE'), ENT_QUOTES, 'UTF-8'); ?></span>
    <ul class="tp-social-share__list">
        <?php foreach($this -> links as $name => $link):
            $label  = Text::_('PLG_CONTENT_SOCIAL_NETWORK_' . strtoupper($name));
        ?>
        <li>
            <a class="tp-social-share__link tp-social-share__link--<?php echo $name; ?>"
               href="<?php echo htmlspecialchars($link, ENT_QUOTES, 'UTF-8'); ?>"
               target="_blank" rel="nofollow noopener noreferrer"
               title="<?php echo htmlspecialchars(Text::sprintf('PLG_CONTENT_SOCIAL_SHARE_ON', $label), ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
