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

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Site\Helper\ViewerHelper;

if ($this->item && $this->viewer) {
    echo ViewerHelper::render($this->viewer, $this->params, $this->poster, (string) $this->item->title);
} elseif ($this->item && $this->poster !== '') {
    // The file is gone: the main image is better than nothing
    echo '<img src="' . $this->escape(ViewerHelper::url($this->poster)) . '" alt="' . $this->escape($this->item->title) . '">';
}
