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
 * One project as a source of YOOtheme Pro.
 */
class ProjectQueryType
{
    public static function config(): array
    {
        $options = [['value' => '', 'text' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_THIS_PROJECT')]];

        foreach (ListsHelper::projects() as $id => $title) {
            $options[] = ['value' => (string) $id, 'text' => $title];
        }

        return [
            'fields' => [
                'tz_portfolio_project' => [
                    'type'       => ProjectType::NAME,
                    'args'       => ['id' => ['type' => 'String']],
                    'metadata'   => [
                        'label'  => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECT'),
                        'group'  => 'TZ Portfolio',
                        'fields' => [
                            'id' => [
                                'label'       => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECT'),
                                'description' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECT_DESC'),
                                'type'        => 'select',
                                'default'     => '',
                                'options'     => $options,
                            ],
                        ],
                    ],
                    'extensions' => ['call' => self::class . '::resolve'],
                ],
            ],
        ];
    }

    public static function resolve($root, array $args): ?object
    {
        return ProjectsHelper::one((int) ($args['id'] ?? 0));
    }
}
