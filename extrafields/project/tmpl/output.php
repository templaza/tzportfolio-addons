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

$projects = $this->projects();

if (!$projects) {
    return;
}

$links = array_map(static fn($project) => '<a href="' . static::escape($project->link) . '">' . static::escape($project->title) . '</a>', $projects);

echo implode($this->params->get('project_separator', 'list') === 'comma' ? ', ' : '<br>', $links);
