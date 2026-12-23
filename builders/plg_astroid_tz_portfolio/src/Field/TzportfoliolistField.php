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

namespace TemPlaza\Plugin\Astroid\TZ_Portfolio\Field;

defined('_JEXEC') or die;

use Astroid\Field\AstroidmultiselectField;
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ListsHelper;

/**
 * Several categories, tags, projects or extra fields. The attribute "source" says which.
 */
class TzportfoliolistField extends AstroidmultiselectField
{
    protected function getOptions()
    {
        $source = (string) $this->element['source'];

        if (!\in_array($source, ['categories', 'tags', 'projects', 'fields'], true) || !class_exists(ListsHelper::class)) {
            return [];
        }

        $options = [];

        foreach (ListsHelper::$source() as $id => $title) {
            $options[] = ['value' => (string) $id, 'text' => $title];
        }

        return $options;
    }
}
