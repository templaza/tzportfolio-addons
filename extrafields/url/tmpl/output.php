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

$link = static::data($this->value);

if ($link['url'] === '') {
    return;
}

$external = preg_match('#^https?://#i', $link['url']) && (int) $this->params->get('url_new_window', 1);
$rel      = array_filter([$external ? 'noopener' : '', (int) $this->params->get('url_nofollow', 0) ? 'nofollow' : '']);
$text     = $link['text'] !== '' ? $link['text'] : rtrim(preg_replace('#^(?:https?://(?:www\.)?|mailto:|tel:)#i', '', $link['url']), '/');
?>
<a href="<?php echo static::escape($link['url']); ?>"<?php echo $external ? ' target="_blank"' : ''; ?><?php
    echo $rel ? ' rel="' . implode(' ', $rel) . '"' : ''; ?>><?php echo static::escape($text); ?><?php
    if ($external) { ?><span class="visually-hidden"> <?php echo static::escape(Text::_('JBROWSERTARGET_NEW_WINDOW')); ?></span><?php } ?></a>
