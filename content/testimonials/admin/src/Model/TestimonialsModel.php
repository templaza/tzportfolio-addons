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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnListModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Site\Helper\TestimonialsHelper;

/**
 * The list of testimonials in the data manager.
 */
class TestimonialsModel extends AddOnListModel
{
    protected function populateState($ordering = 'id', $direction = 'desc')
    {
        $this->setState($this->getName() . '.element', TestimonialsHelper::ELEMENT);

        parent::populateState($ordering, $direction);
    }

    public function getItems()
    {
        $items = parent::getItems() ?: [];
        $ids   = [];

        foreach ($items as $item) {
            $item->value    = SafeContent::data($item->value);
            $item->articles = [];
            $ids            = array_merge($ids, $item->value->articles);
        }

        if ($ids) {
            $db     = $this->getDatabase();
            $query  = $db->getQuery(true)
                ->select($db->quoteName(['id', 'title']))
                ->from($db->quoteName('#__tz_portfolio_content'))
                ->whereIn($db->quoteName('id'), array_values(array_unique($ids)));
            $titles = $db->setQuery($query)->loadAssocList('id', 'title');

            foreach ($items as $item) {
                $item->articles = array_values(array_intersect_key($titles, array_flip($item->value->articles)));
            }
        }

        return $items;
    }
}
