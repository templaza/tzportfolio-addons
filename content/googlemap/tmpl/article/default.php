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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Googlemap\Site\Helper\MapHelper;

if(!$this -> map){
    return;
}

$map    = $this -> map;
$height = $map['height'];
$label  = $map['title'] !== '' ? $map['title'] : Text::_('PLG_CONTENT_GOOGLEMAP_TITLE');

unset($map['height']);
?>
<div class="tp-googlemap" style="height: <?php echo htmlspecialchars($height, ENT_QUOTES, 'UTF-8'); ?>">
<?php if($map['key'] !== ''): ?>
    <div class="tp-googlemap__canvas" role="region"
         aria-label="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>"
         data-tz-googlemap="<?php echo htmlspecialchars(json_encode($map), ENT_QUOTES, 'UTF-8'); ?>"></div>
<?php else: ?>
    <iframe class="tp-googlemap__canvas" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen
            title="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>"
            src="<?php echo htmlspecialchars(MapHelper::embedUrl($map), ENT_QUOTES, 'UTF-8'); ?>"></iframe>
<?php endif; ?>
</div>
