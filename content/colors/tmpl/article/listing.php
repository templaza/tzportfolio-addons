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

if(!$this -> colors || (!$this -> showColors && !$this -> showAco)){
    return;
}

$esc    = static function($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<div class="tz-colors colors-addon<?php echo $this -> listing ? ' tz-colors--listing' : ''; ?>"
     data-copied="<?php echo $esc(Text::_('PLG_CONTENT_COLORS_COPIED')); ?>">
    <?php if($this -> showAco && $this -> aco !== ''){ ?>
    <a class="tz-colors__download stats-action" download="<?php echo $esc($this -> fileName); ?>"
       href="data:application/octet-stream;base64,<?php echo $esc($this -> aco); ?>"
       title="<?php echo $esc(Text::_('PLG_CONTENT_COLORS_DOWNLOAD')); ?>">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="20" height="20" fill="currentColor" aria-hidden="true" focusable="false"><path d="M434.9 191.4l-.8-1-.1-.3-70.1-104.1-70.1 104.1-.2.3-.8 1.1a87.6 87.6 0 0 0-17.2 52.3 88.3 88.3 0 0 0 176.5 0c0-19-5.9-37.1-17.2-52.4z"/><path d="M363.9 362.1a118.4 118.4 0 0 1-95.4-188.2l46-68.4L243.5 0l-148 219.8A182.4 182.4 0 0 0 59.9 328.4C59.9 429.6 142.2 512 243.5 512c95.9 0 174.9-74 182.9-167.8a117.7 117.7 0 0 1-62.5 17.9z"/></svg>
        <span class="visually-hidden"><?php echo $esc(Text::_('PLG_CONTENT_COLORS_DOWNLOAD')); ?></span>
    </a>
    <?php } ?>
    <?php if($this -> showColors){ ?>
    <ul class="tz-colors__chips color-chips">
        <?php foreach($this -> colors as $color){ ?>
        <li><button type="button" class="tz-colors__chip color" data-color="<?php echo $esc($color); ?>"
                    style="background-color: <?php echo $esc($color); ?>;"
                    title="<?php echo $esc($color); ?>"
                    aria-label="<?php echo $esc(Text::sprintf('PLG_CONTENT_COLORS_COPY', $color)); ?>"></button></li>
        <?php } ?>
    </ul>
    <span class="tz-colors__status" role="status" aria-live="polite"></span>
    <?php } ?>
</div>
