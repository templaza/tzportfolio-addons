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
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Model;

// No direct access.
defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnItemModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Helper\CharityHelper;

class PortfolioModel extends AddOnItemModel {

    public function getAddonId(){
        $addon  = $this -> getAddon();

        return $addon && isset($addon -> id) ? (int) $addon -> id : 0;
    }

    public function getCurrency(){
        return CharityHelper::getCurrency($this -> getAddonId());
    }

    public function getDonated(){
        $item   = $this -> getItem();

        return CharityHelper::getDonated($this -> getAddonId(), $item && isset($item -> id) ? $item -> id : 0);
    }
}
