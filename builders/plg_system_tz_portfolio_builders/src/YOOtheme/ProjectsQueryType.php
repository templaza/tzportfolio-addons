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

namespace TemPlaza\Plugin\System\TZ_Portfolio_Builders\YOOtheme;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ListsHelper;
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ProjectsHelper;

/**
 * Several projects as a source of YOOtheme Pro.
 */
class ProjectsQueryType
{
    private const TEXT = 'PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_';

    public static function config(): array
    {
        $orders = [];

        foreach (ProjectsHelper::ORDERS as $order) {
            $orders[] = ['value' => $order, 'text' => Text::_(self::TEXT . 'ORDER_' . strtoupper($order))];
        }

        return [
            'fields' => [
                'tz_portfolio_projects' => [
                    'type'       => ['listOf' => ProjectType::NAME],
                    'args'       => [
                        'categories' => ['type' => ['listOf' => 'String']],
                        'tags'       => ['type' => ['listOf' => 'String']],
                        'featured'   => ['type' => 'String'],
                        'order'      => ['type' => 'String'],
                        'offset'     => ['type' => 'Int'],
                        'limit'      => ['type' => 'Int'],
                    ],
                    'metadata'   => [
                        'label'  => Text::_(self::TEXT . 'PROJECTS'),
                        'group'  => 'TZ Portfolio',
                        'fields' => [
                            'categories' => self::multiple('CATEGORIES', ListsHelper::categories()),
                            'tags'       => self::multiple('TAGS', ListsHelper::tags()),
                            'featured'   => [
                                'label'   => Text::_(self::TEXT . 'FEATURED'),
                                'type'    => 'select',
                                'default' => '',
                                'options' => [
                                    ['value' => '', 'text' => Text::_(self::TEXT . 'FEATURED_ALL')],
                                    ['value' => 'only', 'text' => Text::_(self::TEXT . 'FEATURED_ONLY')],
                                    ['value' => 'hide', 'text' => Text::_(self::TEXT . 'FEATURED_HIDE')],
                                ],
                            ],
                            'order'      => [
                                'label'   => Text::_(self::TEXT . 'ORDER'),
                                'type'    => 'select',
                                'default' => 'newest',
                                'options' => $orders,
                            ],
                            'offset'     => [
                                'label'   => Text::_(self::TEXT . 'OFFSET'),
                                'type'    => 'number',
                                'default' => 0,
                                'attrs'   => ['min' => 0],
                            ],
                            'limit'      => [
                                'label'   => Text::_(self::TEXT . 'LIMIT'),
                                'type'    => 'number',
                                'default' => 6,
                                'attrs'   => ['min' => 1, 'max' => 100],
                            ],
                        ],
                    ],
                    'extensions' => ['call' => self::class . '::resolve'],
                ],
            ],
        ];
    }

    public static function resolve($root, array $args): array
    {
        return ProjectsHelper::find(array_filter($args, static fn($value) => $value !== null) + ['subcategories' => true]);
    }

    private static function multiple(string $name, array $titles): array
    {
        $options = [];

        foreach ($titles as $id => $title) {
            $options[] = ['value' => (string) $id, 'text' => $title];
        }

        return [
            'label'       => Text::_(self::TEXT . $name),
            'description' => Text::_(self::TEXT . $name . '_DESC'),
            'type'        => 'select',
            'default'     => [],
            'options'     => $options,
            'attrs'       => ['multiple' => true, 'class' => 'uk-height-small'],
        ];
    }
}
