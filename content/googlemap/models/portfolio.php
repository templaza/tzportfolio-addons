<?php
/*------------------------------------------------------------------------

# Google Map Addon

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2016 tzportfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Family Website: http://www.templaza.com

# Technical Support:  Forum - http://tzportfolio.com/Forum

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;


jimport('joomla.application.component.modellist');

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}
// Set the table directory
JTable::addIncludePath(JPATH_COMPONENT_ADMINISTRATOR.DS.'tables');

class PlgTZ_Portfolio_PlusContentGooglemapModelPortfolio extends TZ_Portfolio_PlusPluginModelItem{

}