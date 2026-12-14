<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access
defined('_JEXEC') or die;

class PlgTZ_Portfolio_PlusMediaTypeModelLink extends TZ_Portfolio_PlusPluginModelAdmin
{
    public function save($data){

        $input  = JFactory::getApplication() -> input;

        // Get data from form
        $link_data = $input -> get('jform',array(), 'array');
        $link_data = $link_data['media']['link'];

        $this -> __save($data,$link_data);
    }
}