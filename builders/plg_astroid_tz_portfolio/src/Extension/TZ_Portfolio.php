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

namespace TemPlaza\Plugin\Astroid\TZ_Portfolio\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ViewHelper;

/**
 * Astroid finds the widgets of an enabled plugin in its folder "elements" by itself.
 */
final class TZ_Portfolio extends CMSPlugin
{
    protected $autoloadLanguage = true;

    /**
     * The widgets use the strings of the system plugin.
     */
    public function loadLanguage($extension = '', $basePath = JPATH_ADMINISTRATOR)
    {
        if (class_exists(ViewHelper::class)) {
            ViewHelper::loadLanguage();
        }

        return parent::loadLanguage($extension, $basePath);
    }
}
