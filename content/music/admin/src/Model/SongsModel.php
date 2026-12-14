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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnListModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\MusicHelper;

/**
 * The list of songs in the data manager.
 */
class SongsModel extends AddOnListModel
{
    protected function populateState($ordering = 'id', $direction = 'desc'){
        $this -> setState($this -> getName() . '.element', MusicHelper::ELEMENT);

        parent::populateState($ordering, $direction);
    }

    public function getItems(){
        $items  = parent::getItems();

        if(!$items){
            return array();
        }

        $ids    = array();

        foreach($items as $item){
            $item -> value  = MusicHelper::value($item -> value);
            $item -> albums = array();
            $ids            = array_merge($ids, $item -> value -> contentid);
        }

        if($ids){
            $db     = $this -> getDatabase();
            $query  = $db -> getQuery(true)
                -> select($db -> quoteName(array('id', 'title')))
                -> from($db -> quoteName('#__tz_portfolio_content'))
                -> whereIn($db -> quoteName('id'), array_values(array_unique($ids)), ParameterType::INTEGER);
            $titles = $db -> setQuery($query) -> loadAssocList('id', 'title');

            foreach($items as $item){
                foreach($item -> value -> contentid as $id){
                    if(isset($titles[$id])){
                        $item -> albums[$id]    = (string) $titles[$id];
                    }
                }
            }
        }

        return $items;
    }
}
