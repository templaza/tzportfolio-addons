<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Administrator\Model;


// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnListModel;

class AmountsModel extends AddOnListModel {
    protected function populateState($ordering = 'id', $direction = 'desc'){
        $this -> setState($this -> getName().'.element','amounts');
        parent::populateState($ordering, $direction);
    }

    /**
     * The data manager calls the model named after the element once the amount is stored: nothing more to do.
     */
    public function save($data){
        return true;
    }
}
