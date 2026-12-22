<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: https://tzportfolio.com

# Technical Support:  https://github.com/templaza/tzportfolio-addons/issues

-------------------------------------------------------------------------*/

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
?>
<div role="group" aria-labelledby="<?php echo $this->getSearchId(); ?>-lbl">
    <label class="group-label" id="<?php echo $this->getSearchId(); ?>-lbl"><?php echo static::escape($this->getTitle()); ?></label>
    <div style="display: flex; gap: .5rem;">
        <?php foreach (['FROM' => $from, 'TO' => $to] as $key => $current) { ?>
        <input type="number" class="form-control" style="flex: 1 1 0; min-width: 0;" name="<?php echo $this->getSearchName(); ?>"
               step="any" value="<?php echo static::escape($current); ?>" aria-label="<?php echo static::escape($this->getTitle() . ': ' . Text::_('PLG_EXTRAFIELDS_NUMBER_' . $key)); ?>"
               placeholder="<?php echo static::escape(Text::_('PLG_EXTRAFIELDS_NUMBER_' . $key)); ?>">
        <?php } ?>
    </div>
</div>
