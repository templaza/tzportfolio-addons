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

class SppagebuilderAddonTz_project extends SppagebuilderAddons
{
    public function render()
    {
        if (!class_exists(ViewHelper::class)) {
            return '';
        }

        $settings = $this->addon->settings;
        $options  = [];

        foreach (['layout', 'ratio', 'heading', 'show_image', 'show_title', 'show_category', 'show_date', 'show_intro', 'intro_words', 'button', 'fields'] as $name) {
            $options[$name] = $settings->$name ?? null;
        }

        $html = ViewHelper::project((int) ($settings->project ?? 0), $options);

        return '<div class="sppb-addon sppb-addon-tz-project"><div class="sppb-addon-content">' . $html . '</div></div>';
    }

    /**
     * The editor of SP Page Builder draws the addon again without the page, so it asks for the stylesheet here.
     */
    public function stylesheets()
    {
        return class_exists(ViewHelper::class) ? [ViewHelper::stylesheet()] : [];
    }
}
