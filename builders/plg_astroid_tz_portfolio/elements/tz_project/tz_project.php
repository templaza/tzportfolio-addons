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

use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ViewHelper;

/**
 * @var  array                      $displayData
 * @var  \Joomla\Registry\Registry  $params
 */
extract($displayData);

if (!class_exists(ViewHelper::class)) {
    return;
}

echo ViewHelper::project((int) $params->get('tzp_project', 0), [
    'layout'        => $params->get('tzp_layout'),
    'ratio'         => $params->get('tzp_ratio'),
    'heading'       => $params->get('tzp_heading'),
    'show_image'    => $params->get('tzp_show_image'),
    'show_title'    => $params->get('tzp_show_title'),
    'show_category' => $params->get('tzp_show_category'),
    'show_date'     => $params->get('tzp_show_date'),
    'show_intro'    => $params->get('tzp_show_intro'),
    'intro_words'   => $params->get('tzp_intro_words'),
    'button'        => $params->get('tzp_button'),
    'fields'        => json_decode((string) $params->get('tzp_fields', '[]'), true),
]);
