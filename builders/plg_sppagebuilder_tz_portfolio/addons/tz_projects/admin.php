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
    'addon_name' => 'tz_projects',
    'title'      => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECTS_ADDON'),
    'desc'       => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECTS_WIDGET_DESC'),
    'category'   => 'TZ Portfolio',
    'icon'       => '<svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg"><path opacity=".5" d="M3 3h11v9H3zM18 3h11v9H18z" fill="currentColor"/><path fill-rule="evenodd" clip-rule="evenodd" d="M2 1a1 1 0 00-1 1v11a1 1 0 001 1h13a1 1 0 001-1V2a1 1 0 00-1-1H2zm1 2h11v9H3V3zM17 2a1 1 0 011-1h12a1 1 0 011 1v11a1 1 0 01-1 1H18a1 1 0 01-1-1V2zm2 1v9h10V3H19zM1 19a1 1 0 011-1h13a1 1 0 011 1v11a1 1 0 01-1 1H2a1 1 0 01-1-1V19zm2 1v9h11v-9H3zM17 19a1 1 0 011-1h12a1 1 0 011 1v11a1 1 0 01-1 1H18a1 1 0 01-1-1V19zm2 1v9h10v-9H19z" fill="currentColor"/></svg>',
    'settings'   => [
        'projects' => [
            'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_GROUP_PROJECTS'),
            'fields' => [
                'source' => [
                    'type'   => 'select',
                    'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SOURCE'),
                    'desc'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SOURCE_DESC'),
                    'values' => [
                        'filter' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SOURCE_FILTER'),
                        'pick' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SOURCE_PICK'),
                        'related' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SOURCE_RELATED'),
                    ],
                    'std'    => 'filter',
                ],

                'ids' => [
                    'type'     => 'select',
                    'title'    => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PICK'),
                    'desc'     => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PICK_DESC'),
                    'values'   => ListsHelper::projects(),
                    'multiple' => true,
                    'depends'  => [['source', '=', 'pick']],
                ],

                'categories' => [
                    'type'     => 'select',
                    'title'    => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_CATEGORIES'),
                    'desc'     => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_CATEGORIES_DESC'),
                    'values'   => ListsHelper::categories(),
                    'multiple' => true,
                    'depends'  => [['source', '=', 'filter']],
                ],

                'subcategories' => [
                    'type'    => 'checkbox',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SUBCATEGORIES'),
                    'std'     => 1,
                    'depends' => [['source', '=', 'filter']],
                ],

                'tags' => [
                    'type'     => 'select',
                    'title'    => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_TAGS'),
                    'desc'     => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_TAGS_DESC'),
                    'values'   => ListsHelper::tags(),
                    'multiple' => true,
                    'depends'  => [['source', '=', 'filter']],
                ],

                'featured' => [
                    'type'    => 'select',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_FEATURED'),
                    'values'  => [
                        '' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_FEATURED_ALL'),
                        'only' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_FEATURED_ONLY'),
                        'hide' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_FEATURED_HIDE'),
                    ],
                    'std'     => '',
                    'depends' => [['source', '=', 'filter']],
                ],

                'order' => [
                    'type'    => 'select',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_ORDER'),
                    'values'  => [
                        'newest' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_ORDER_NEWEST'),
                        'oldest' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_ORDER_OLDEST'),
                        'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_ORDER_TITLE'),
                        'hits' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_ORDER_HITS'),
                        'ordering' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_ORDER_ORDERING'),
                        'random' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_ORDER_RANDOM'),
                    ],
                    'std'     => 'newest',
                    'depends' => [['source', '!=', 'pick']],
                ],

                'limit' => [
                    'type'    => 'slider',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LIMIT'),
                    'min'     => 1,
                    'max'     => 48,
                    'std'     => 6,
                    'depends' => [['source', '!=', 'pick']],
                ],
            ],
        ],

        'layout_options' => [
            'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_GROUP_LAYOUT'),
            'fields' => [
                'layout' => [
                    'type'   => 'select',
                    'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LAYOUT'),
                    'values' => [
                        'cards' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LAYOUT_CARDS'),
                        'overlay' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LAYOUT_OVERLAY'),
                        'list' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_LAYOUT_LIST'),
                    ],
                    'std'    => 'cards',
                ],

                'columns' => [
                    'type'  => 'slider',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_COLUMNS'),
                    'min'   => 1,
                    'max'   => 6,
                    'std'   => 3,
                ],

                'columns_tablet' => [
                    'type'  => 'slider',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_COLUMNS_TABLET'),
                    'min'   => 1,
                    'max'   => 6,
                    'std'   => 2,
                ],

                'columns_phone' => [
                    'type'  => 'slider',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_COLUMNS_PHONE'),
                    'min'   => 1,
                    'max'   => 3,
                    'std'   => 1,
                ],

                'gap' => [
                    'type'  => 'slider',
                    'title' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_GAP'),
                    'min'   => 0,
                    'max'   => 80,
                    'std'   => 24,
                ],

                'ratio' => [
                    'type'   => 'select',
                    'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_RATIO'),
                    'values' => [
                        '4-3' => '4:3',
                        '3-2' => '3:2',
                        '16-9' => '16:9',
                        '1-1' => '1:1',
                        '3-4' => '3:4',
                        'none' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_RATIO_NONE'),
                    ],
                    'std'    => '4-3',
                ],
            ],
        ],

        'content_options' => [
            'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_GROUP_CONTENT'),
            'fields' => [
                'heading' => [
                    'type'   => 'select',
                    'title'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_HEADING'),
                    'desc'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_HEADING_DESC'),
                    'values' => [
                        'h2' => 'H2',
                        'h3' => 'H3',
                        'h4' => 'H4',
                        'h5' => 'H5',
                        'h6' => 'H6',
                        'div' => 'div',
                    ],
                    'std'    => 'h3',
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
                    'std'   => 0,
                ],

                'intro_words' => [
                    'type'    => 'slider',
                    'title'   => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_INTRO_WORDS'),
                    'min'     => 5,
                    'max'     => 100,
                    'std'     => 20,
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
