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

// No direct access.
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Link\Site\Helper\LinkHelper;

if(!$this -> item || !$this -> link){
    return;
}
?>
<div class="TzLink">
    <?php echo LinkHelper::render($this -> link); ?>
    <?php if($this -> params -> get('show_intro', 1) && $this -> intro !== ''): // Article text, filtered when the article is saved ?>
    <div class="introtext">
        <?php echo $this -> intro; ?>
    </div>
    <?php endif; ?>
</div>
