<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnListModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Helper\AttachmentHelper;

/**
 * The list of attachments in the data manager.
 */
class AttachesModel extends AddOnListModel
{
    protected function populateState($ordering = 'id', $direction = 'desc'){
        $this -> setState($this -> getName() . '.element', AttachmentHelper::ELEMENT);

        parent::populateState($ordering, $direction);
    }

    public function getItems(){
        $items  = parent::getItems();

        if(!$items){
            return array();
        }

        $ids    = array();

        foreach($items as $item){
            $item -> value          = AttachmentHelper::value($item -> value);
            $item -> content_title  = '';

            if((int) $item -> content_id > 0){
                $ids[]  = (int) $item -> content_id;
            }
        }

        if($ids){
            $db     = $this -> getDatabase();
            $query  = $db -> getQuery(true)
                -> select($db -> quoteName(array('id', 'title')))
                -> from($db -> quoteName('#__tz_portfolio_content'))
                -> whereIn($db -> quoteName('id'), array_values(array_unique($ids)), ParameterType::INTEGER);
            $titles = $db -> setQuery($query) -> loadAssocList('id', 'title');

            foreach($items as $item){
                $item -> content_title  = (string) ($titles[(int) $item -> content_id] ?? '');
            }
        }

        return $items;
    }
}
