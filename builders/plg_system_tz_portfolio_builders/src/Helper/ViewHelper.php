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

namespace TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;

/**
 * Shows projects the same way in every builder.
 */
class ViewHelper
{
    private const DEFAULTS = [
        'projects' => [
            'layout'         => 'cards',
            'columns'        => 3,
            'columns_tablet' => 2,
            'columns_phone'  => 1,
            'gap'            => 24,
            'ratio'          => '4-3',
            'heading'        => 'h3',
            'show_category'  => true,
            'show_date'      => false,
            'show_intro'     => false,
            'intro_words'    => 20,
            'button'         => '',
            'fields'         => [],
        ],
        'project' => [
            'layout'         => 'left',
            'ratio'          => '4-3',
            'heading'        => 'h2',
            'show_image'     => true,
            'show_title'     => true,
            'show_category'  => true,
            'show_date'      => false,
            'show_intro'     => true,
            'intro_words'    => 0,
            'button'         => '',
            'fields'         => [],
        ],
    ];

    private const LAYOUTS = ['projects' => ['cards', 'overlay', 'list'], 'project' => ['left', 'right', 'top', 'plain']];

    private const RATIOS = ['4-3', '3-2', '16-9', '1-1', '3-4', 'none'];

    /**
     * Several projects.
     *
     * @param   array  $options  The options of ProjectsHelper::find() and of the layout
     */
    public static function projects(array $options): string
    {
        $options  = self::clean('projects', $options);
        $projects = ProjectsHelper::find($options);

        return $projects ? self::render('projects', ['projects' => $projects, 'options' => (object) $options]) : self::nothing();
    }

    /**
     * One project.
     */
    public static function project(int $id, array $options): string
    {
        $options = self::clean('project', $options);
        $project = ProjectsHelper::one($id, ['fields' => $options['fields']]);

        return $project ? self::render('project', ['project' => $project, 'options' => (object) $options]) : self::nothing();
    }

    public static function escape($text): string
    {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * The start of the text as plain words. 0 words: the whole text.
     */
    public static function intro(object $project, int $words): string
    {
        $text = preg_replace('/\{[a-z][^{}]*\}/i', '', (string) $project->introtext);
        $text = html_entity_decode(strip_tags(str_replace(['</p>', '<br', '</li>'], [' </p>', ' <br', ' </li>'], $text)), ENT_QUOTES, 'UTF-8');
        $list = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return $words > 0 && \count($list) > $words ? implode(' ', \array_slice($list, 0, $words)) . '…' : implode(' ', $list);
    }

    /**
     * The image, or the first letter of the title.
     */
    public static function image(object $project, string $size): string
    {
        $file = ProjectsHelper::image($project, $size);

        if ($file === '') {
            return '<span class="tz-builder__letter" aria-hidden="true">' . self::escape(mb_strtoupper(mb_substr(trim($project->title), 0, 1))) . '</span>';
        }

        $attributes = '';

        if ($pixels = @getimagesize(JPATH_ROOT . '/' . $file)) {
            $attributes = ' width="' . (int) $pixels[0] . '" height="' . (int) $pixels[1] . '"';
        }

        $url = Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', $file)));

        // The title is next to the image, so the image itself stays silent for screen readers
        return '<img src="' . self::escape($url) . '" alt=""' . $attributes . ' loading="lazy" decoding="async">';
    }

    public static function date(object $project): string
    {
        return '<time datetime="' . self::escape(HTMLHelper::_('date', $project->created, 'Y-m-d')) . '">'
            . self::escape(HTMLHelper::_('date', $project->created, Text::_('DATE_FORMAT_LC3'))) . '</time>';
    }

    /**
     * The address of the stylesheet for builders that load it themselves.
     */
    public static function stylesheet(): string
    {
        return Uri::root(true) . '/media/plg_system_tz_portfolio_builders/css/builders.css';
    }

    /**
     * The strings of the layouts and of the options in the builders.
     */
    public static function loadLanguage(): void
    {
        $language = Factory::getApplication()->getLanguage();

        $language->load('plg_system_tz_portfolio_builders', JPATH_ADMINISTRATOR)
            || $language->load('plg_system_tz_portfolio_builders', \dirname(__DIR__, 2));
    }

    private static function clean(string $view, array $options): array
    {
        $defaults = self::DEFAULTS[$view];

        foreach ($defaults as $name => $default) {
            $value = $options[$name] ?? null;

            if ($value === null || $value === '') {
                $options[$name] = $default;
            } elseif (\is_bool($default)) {
                $options[$name] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif (\is_int($default)) {
                $options[$name] = max(0, (int) $value);
            } elseif (\is_string($default)) {
                $options[$name] = trim((string) $value);
            }
        }

        $options['fields'] = ProjectsHelper::ids($options['fields']);

        if (!\in_array($options['layout'], self::LAYOUTS[$view], true)) {
            $options['layout'] = $defaults['layout'];
        }

        if (!\in_array($options['ratio'], self::RATIOS, true)) {
            $options['ratio'] = $defaults['ratio'];
        }

        if (!preg_match('/^h[1-6]$|^div$/', $options['heading'])) {
            $options['heading'] = $defaults['heading'];
        }

        if ($view === 'projects') {
            foreach (['columns', 'columns_tablet', 'columns_phone'] as $name) {
                $options[$name] = min(6, max(1, $options[$name]));
            }

            $options['gap'] = min(120, $options['gap']);
        }

        return $options;
    }

    private static function render(string $view, array $data): string
    {
        $app = Factory::getApplication();
        $doc = $app->getDocument();

        if ($doc && method_exists($doc, 'getWebAssetManager')) {
            $doc->getWebAssetManager()->registerAndUseStyle('plg_system_tz_portfolio_builders', 'plg_system_tz_portfolio_builders/builders.css', ['version' => 'auto']);
        }

        self::loadLanguage();

        // A template can replace the layouts in html/plg_system_tz_portfolio_builders
        return (static function (string $layoutPath, array $layoutData) {
            extract($layoutData, EXTR_SKIP);
            ob_start();
            include $layoutPath;

            return trim(ob_get_clean());
        })(PluginHelper::getLayoutPath('system', 'tz_portfolio_builders', $view), $data);
    }

    /**
     * Nothing for a visitor. Somebody who can edit sees why the place is empty.
     */
    private static function nothing(): string
    {
        $app  = Factory::getApplication();
        $user = $app->getIdentity();

        if (!$user || !$user->authorise('core.edit', 'com_tz_portfolio')) {
            return '';
        }

        self::loadLanguage();

        return '<p class="tz-builder__empty">' . Text::_('PLG_SYSTEM_TZ_PORTFOLIO_BUILDERS_EMPTY') . '</p>';
    }
}
