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

use Joomla\CMS\Language\Text;
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ListsHelper;
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ViewHelper;

if (!class_exists(ViewHelper::class)) {
    return;
}

ViewHelper::loadLanguage();

SpAddonsConfig::addonConfig([
    'type'       => 'content',
    'addon_name' => 'tz_project',
    'title'      => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECT_ADDON'),
    'desc'       => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECT_WIDGET_DESC'),
    'category'   => 'TZ Portfolio',
    'icon'       => '<svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg"><path opacity=".5" d="M20 8h10v2H20zM20 14h10v2H20zM20 20h7v2h-7z" fill="currentColor"/><path fill-rule="evenodd" clip-rule="evenodd" d="M2 6a1 1 0 00-1 1v18a1 1 0 001 1h14a1 1 0 001-1V7a1 1 0 00-1-1H2zm1 2h12v11.6l-3.3-3.3a1 1 0 00-1.4 0L3 23.6V8zm2.4 16H15v-1.600l-4-4L5.400 24z" fill="currentColor"/></svg>',
    'settings'   => [
        'project_options' => [
            'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_GROUP_PROJECT'),
            'fields' => [
                'project' => [
                    'type'   => 'select',
                    'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECT'),
                    'desc'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECT_DESC'),
                    'values' => [0 => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_THIS_PROJECT')] + ListsHelper::projects(),
                    'std'    => 0,
                ],
            ],
        ],

        'layout_options' => [
            'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_GROUP_LAYOUT'),
            'fields' => [
                'show_image' => [
                    'type'  => 'checkbox',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SHOW_IMAGE'),
                    'std'   => 1,
                ],

                'layout' => [
                    'type'    => 'select',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LAYOUT'),
                    'values'  => [
                        'left' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LAYOUT_LEFT'),
                        'right' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LAYOUT_RIGHT'),
                        'top' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LAYOUT_TOP'),
                    ],
                    'std'     => 'left',
                    'depends' => [['show_image', '=', 1]],
                ],

                'ratio' => [
                    'type'    => 'select',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_RATIO'),
                    'values'  => [
                        '4-3' => '4:3',
                        '3-2' => '3:2',
                        '16-9' => '16:9',
                        '1-1' => '1:1',
                        '3-4' => '3:4',
                        'none' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_RATIO_NONE'),
                    ],
                    'std'     => '4-3',
                    'depends' => [['show_image', '=', 1]],
                ],
            ],
        ],

        'content_options' => [
            'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_GROUP_CONTENT'),
            'fields' => [
                'show_title' => [
                    'type'  => 'checkbox',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SHOW_TITLE'),
                    'std'   => 1,
                ],

                'heading' => [
                    'type'    => 'select',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_HEADING'),
                    'desc'    => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_HEADING_DESC'),
                    'values'  => [
                        'h2' => 'H2',
                        'h3' => 'H3',
                        'h4' => 'H4',
                        'h5' => 'H5',
                        'h6' => 'H6',
                        'div' => 'div',
                    ],
                    'std'     => 'h2',
                    'depends' => [['show_title', '=', 1]],
                ],

                'show_category' => [
                    'type'  => 'checkbox',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SHOW_CATEGORY'),
                    'std'   => 1,
                ],

                'show_date' => [
                    'type'  => 'checkbox',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SHOW_DATE'),
                    'std'   => 0,
                ],

                'show_intro' => [
                    'type'  => 'checkbox',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SHOW_INTRO'),
                    'std'   => 1,
                ],

                'intro_words' => [
                    'type'    => 'slider',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_INTRO_WORDS'),
                    'min'     => 0,
                    'max'     => 200,
                    'std'     => 0,
                    'depends' => [['show_intro', '=', 1]],
                ],

                'fields' => [
                    'type'     => 'select',
                    'title'    => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SHOW_FIELDS'),
                    'desc'     => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SHOW_FIELDS_DESC'),
                    'values'   => ListsHelper::fields(),
                    'multiple' => true,
                ],

                'button' => [
                    'type'  => 'text',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_BUTTON'),
                    'desc'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_BUTTON_DESC'),
                    'std'   => '',
                ],
            ],
        ],
    ],
]);
