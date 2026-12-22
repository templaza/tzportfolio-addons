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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Administrator\Model;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnListModel;

class GalleriesModel extends AddOnListModel
{
    protected function populateState($ordering = 'd.id', $direction = 'desc')
    {
        $this->setState($this->getName() . '.element', GalleryHelper::ELEMENT);
        $this->setState('filter.search', trim((string) $this->getUserStateFromRequest($this->context . '.filter.search', 'filter_search', '', 'string')));

        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.search'));
    }

    protected function getListQuery()
    {
        $query = parent::getListQuery();

        if (($search = (string) $this->getState('filter.search')) !== '') {
            // The value is JSON: quotes and slashes are stored with a backslash
            $text = substr(json_encode($search, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1);
            $text = '%' . addcslashes($text, '%_\\') . '%';
            $query->where($this->getDatabase()->quoteName('d.value') . ' LIKE :search')->bind(':search', $text);
        }

        return $query;
    }

    public function getItems()
    {
        $items = parent::getItems() ?: [];

        foreach ($items as $item) {
            $item->value     = SafeContent::data($item->value);
            $item->value->id = (int) $item->id;
        }

        return $items;
    }
}
