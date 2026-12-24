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

use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ProjectsHelper;
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ViewHelper;

/**
 * @var  array                      $displayData
 * @var  \Joomla\Registry\Registry  $params
 */
extract($displayData);

if (!class_exists(ViewHelper::class)) {
    return;
}

$options = [
    'layout'         => $params->get('tzp_layout'),
    'columns'        => $params->get('tzp_columns'),
    'columns_tablet' => $params->get('tzp_columns_tablet'),
    'columns_phone'  => $params->get('tzp_columns_phone'),
    'gap'            => $params->get('tzp_gap'),
    'ratio'          => $params->get('tzp_ratio'),
    'heading'        => $params->get('tzp_heading'),
    'show_category'  => $params->get('tzp_show_category'),
    'show_date'      => $params->get('tzp_show_date'),
    'show_intro'     => $params->get('tzp_show_intro'),
    'intro_words'    => $params->get('tzp_intro_words'),
    'button'         => $params->get('tzp_button'),
    'fields'         => json_decode((string) $params->get('tzp_fields', '[]'), true),
    'order'          => $params->get('tzp_order', 'newest'),
    'limit'          => $params->get('tzp_limit', 6),
];

// A field that is hidden in the window keeps its value, so only those of the chosen source count
switch ($params->get('tzp_source', 'filter')) {
    case 'pick':
        $options['ids'] = ProjectsHelper::ids(json_decode((string) $params->get('tzp_ids', '[]'), true));
        break;

    case 'related':
        $options['related'] = true;
        break;

    default:
        $options['categories']    = json_decode((string) $params->get('tzp_categories', '[]'), true);
        $options['subcategories'] = (bool) $params->get('tzp_subcategories', 1);
        $options['tags']          = json_decode((string) $params->get('tzp_tags', '[]'), true);
        $options['featured']      = $params->get('tzp_featured', '');
}

echo ViewHelper::projects($options);
