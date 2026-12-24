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

class SppagebuilderAddonTz_projects extends SppagebuilderAddons
{
    public function render()
    {
        if (!class_exists(ViewHelper::class)) {
            return '';
        }

        $settings = $this->addon->settings;
        $options  = [];

        foreach (['layout', 'columns', 'columns_tablet', 'columns_phone', 'gap', 'ratio', 'heading', 'show_category', 'show_date', 'show_intro', 'intro_words', 'button', 'fields', 'order', 'limit'] as $name) {
            $options[$name] = $settings->$name ?? null;
        }

        // A setting that is hidden in the editor keeps its value, so only those of the chosen source count
        switch ($settings->source ?? 'filter') {
            case 'pick':
                $options['ids'] = ProjectsHelper::ids($settings->ids ?? []);
                break;

            case 'related':
                $options['related'] = true;
                break;

            default:
                $options['categories']    = $settings->categories ?? [];
                $options['subcategories'] = (bool) ($settings->subcategories ?? true);
                $options['tags']          = $settings->tags ?? [];
                $options['featured']      = $settings->featured ?? '';
        }

        $html = ViewHelper::projects($options);

        return '<div class="sppb-addon sppb-addon-tz-projects"><div class="sppb-addon-content">' . $html . '</div></div>';
    }

    /**
     * The editor of SP Page Builder draws the addon again without the page, so it asks for the stylesheet here.
     */
    public function stylesheets()
    {
        return class_exists(ViewHelper::class) ? [ViewHelper::stylesheet()] : [];
    }
}
