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

use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ViewHelper;

/**
 * Adds projects to the dynamic content of YOOtheme Pro.
 */
class SourceListener
{
    public static function initSource($source): void
    {
        ViewHelper::loadLanguage();

        $source->objectType(ProjectType::NAME, ProjectType::config());
        $source->queryType(ProjectQueryType::config());
        $source->queryType(ProjectsQueryType::config());
    }
}
