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

$link   = isset($item, $link) && $item ? LinkHelper::prepare($link) : null;

if(!$link){
    return;
}

LinkHelper::useAssets();
?>
<div class="TzLink">
    <?php echo LinkHelper::render($link); ?>
    <?php if($params -> get('show_introtext', 1) && !empty($item -> introtext)): // Article text, filtered when the article is saved ?>
    <div class="introtext">
        <?php echo $item -> introtext; ?>
    </div>
    <?php endif; ?>
</div>
