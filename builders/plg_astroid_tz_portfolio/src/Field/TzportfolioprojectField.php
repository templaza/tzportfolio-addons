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

use Astroid\Field\AstroidlistField;
use TemPlaza\Plugin\System\TZ_Portfolio_Builders\Helper\ListsHelper;

/**
 * One project.
 */
class TzportfolioprojectField extends AstroidlistField
{
    protected function getOptions()
    {
        $options = parent::getOptions();

        if (class_exists(ListsHelper::class)) {
            foreach (ListsHelper::projects() as $id => $title) {
                $options[] = (object) ['value' => (string) $id, 'text' => $title];
            }
        }

        return $options;
    }
}
