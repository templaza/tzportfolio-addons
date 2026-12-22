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

$data = static::data($this->value);

if ($data['address'] === '') {
    return;
}

$url = $this->mapUrl();

echo $url !== '' ? '<a href="' . static::escape($url) . '" target="_blank" rel="noopener">' . static::escape($data['address']) . '</a>'
    : static::escape($data['address']);
