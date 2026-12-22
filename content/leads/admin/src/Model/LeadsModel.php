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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnListModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\LeadsHelper;

/**
 * The list of leads in the data manager.
 */
class LeadsModel extends AddOnListModel
{
    protected function populateState($ordering = 'd.id', $direction = 'desc')
    {
        $this->setState($this->getName() . '.element', LeadsHelper::ELEMENT);
        $this->setState('filter.search', trim((string) $this->getUserStateFromRequest($this->context . '.filter.search', 'filter_search', '', 'string')));
        $this->setState('filter.status', (string) $this->getUserStateFromRequest($this->context . '.filter.status', 'filter_status', '', 'cmd'));

        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.search') . ':' . $this->getState('filter.status'));
    }

    protected function getListQuery()
    {
        $query = parent::getListQuery();
        $db    = $this->getDatabase();

        $query->select($db->quoteName('c.title', 'current_title'))
            ->join('LEFT', $db->quoteName('#__tz_portfolio_content', 'c') . ' ON c.id = d.content_id');

        if (in_array($this->getState('filter.status'), SafeContent::STATUSES, true)) {
            $status = '%"status":"' . $this->getState('filter.status') . '"%';
            $query->where($db->quoteName('d.value') . ' LIKE :status')->bind(':status', $status);
        }

        if (($search = (string) $this->getState('filter.search')) !== '') {
            // The value is JSON: quotes and slashes are stored with a backslash
            $text = substr(json_encode($search, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1);
            $text = '%' . addcslashes($text, '%_\\') . '%';
            $query->where($db->quoteName('d.value') . ' LIKE :search')->bind(':search', $text);
        }

        return $query;
    }

    public function getItems()
    {
        $items = parent::getItems() ?: [];

        foreach ($items as $item) {
            $item->value   = SafeContent::data($item->value);
            $item->project = (string) ($item->current_title ?? '') !== '' ? $item->current_title : $item->value->article;
        }

        return $items;
    }

    /**
     * The number of leads per status.
     *
     * @return  int[]
     */
    public function getCounts(): array
    {
        $db     = $this->getDatabase();
        $counts = [];
        $addon  = (int) $this->getState($this->getName() . '.addon_id');

        foreach (SafeContent::STATUSES as $status) {
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__tz_portfolio_addon_data'))
                ->where('extension_id = ' . $addon)
                ->where('element = ' . $db->quote(LeadsHelper::ELEMENT))
                ->where($db->quoteName('value') . ' LIKE ' . $db->quote('%"status":"' . $status . '"%'));

            $counts[$status] = (int) $db->setQuery($query)->loadResult();
        }

        return $counts;
    }
}
