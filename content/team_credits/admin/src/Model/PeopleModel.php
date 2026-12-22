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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnListModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper\TeamHelper;

/**
 * The list of people in the data manager.
 */
class PeopleModel extends AddOnListModel
{
    protected function populateState($ordering = 'd.ordering', $direction = 'asc')
    {
        $this->setState($this->getName() . '.element', TeamHelper::ELEMENT);

        parent::populateState($ordering, $direction);
    }

    public function getItems()
    {
        $items = parent::getItems() ?: [];
        $count = TeamHelper::countCredits();

        foreach ($items as $item) {
            $item->value    = SafeContent::person($item->value);
            $item->projects = $count[$item->id] ?? 0;
        }

        return $items;
    }
}
