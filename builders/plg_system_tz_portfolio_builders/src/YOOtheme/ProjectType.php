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
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ViewHelper;

/**
 * What YOOtheme Pro can map from a project.
 */
class ProjectType
{
    public const NAME = 'TzPortfolioProject';

    private const TEXTS = ['title', 'intro', 'introtext', 'fulltext', 'category', 'tags', 'author'];

    private const IMAGES = ['image' => 'large', 'image_small' => 'small', 'image_full' => 'full'];

    public static function config(): array
    {
        $fields = [];

        foreach (self::TEXTS as $name) {
            $fields[$name] = self::field($name, ['filters' => ['limit']]);
        }

        foreach (['link', 'category_link'] as $name) {
            $fields[$name] = self::field($name);
        }

        foreach (array_keys(self::IMAGES) as $name) {
            $fields[$name] = self::field($name);
        }

        $fields['created'] = self::field('created', ['filters' => ['date']]);
        $fields['hits']    = self::field('hits');
        $group             = Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_FIELDS');

        foreach (ListsHelper::fields() as $id => $title) {
            $fields['field_' . $id] = [
                'type'       => 'String',
                'metadata'   => ['label' => $title, 'group' => $group, 'filters' => ['limit']],
                'extensions' => ['call' => ['func' => self::class . '::extraField', 'args' => ['field' => (int) $id]]],
            ];
        }

        return [
            'fields'   => $fields,
            'metadata' => ['type' => true, 'label' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_PROJECT')],
        ];
    }

    /**
     * The value of a property.
     */
    public static function value($project, $args): string
    {
        $name = $args['name'] ?? '';

        if (isset(self::IMAGES[$name])) {
            return ProjectsHelper::image($project, self::IMAGES[$name]);
        }

        return match ($name) {
            'intro' => ViewHelper::intro($project, 0),
            'tags'  => implode(', ', $project->tags),
            default => (string) ($project->$name ?? ''),
        };
    }

    /**
     * The value of an extra field.
     */
    public static function extraField($project, $args): string
    {
        // Read once for a project, and only when a field is mapped
        if (!isset($project->allFields)) {
            $project->allFields = ProjectsHelper::one($project->id, ['fields' => true])->fields ?? [];
        }

        return $project->allFields[(int) ($args['field'] ?? 0)]->value ?? '';
    }

    private static function field(string $name, array $metadata = []): array
    {
        return [
            'type'       => 'String',
            'metadata'   => ['label' => Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_SOURCE_' . strtoupper($name))] + $metadata,
            'extensions' => ['call' => ['func' => self::class . '::value', 'args' => ['name' => $name]]],
        ];
    }
}
