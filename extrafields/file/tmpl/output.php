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

if ($data['file'] === '') {
    return;
}

$src     = static::address($data['file']);
$text    = $data['text'] !== '' ? $data['text'] : rawurldecode(basename((string) parse_url($src, PHP_URL_PATH)));
$details = (int) $this->params->get('file_details', 1) ? static::details($data['file']) : '';
?>
<a href="<?php echo static::escape($src); ?>"<?php echo (int) $this->params->get('file_download', 0) ? ' download' : ' target="_blank" rel="noopener"'; ?>><?php
    echo static::escape($text); ?></a><?php if ($details !== '') { ?> <small>(<?php echo static::escape($details); ?>)</small><?php } ?>
