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

$data = static::data($this->value);

if ($data['image'] === '') {
    return;
}

$src   = static::address($data['image']);
$width = max(0, (int) $this->params->get('image_width', 160));
$link  = (int) $this->params->get('image_link', 1);
$img   = '<img src="' . static::escape($src) . '" alt="' . static::escape($data['alt']) . '" loading="lazy" style="height: auto; max-width: '
    . ($width ? 'min(100%, ' . $width . 'px)' : '100%') . ';">';

echo $link ? '<a href="' . static::escape($src) . '" target="_blank" rel="noopener" aria-label="'
    . static::escape(trim(Text::_('PLG_EXTRAFIELDS_IMAGE_OPEN') . ': ' . $data['alt'], ': ')) . '">' . $img . '</a>' : $img;
