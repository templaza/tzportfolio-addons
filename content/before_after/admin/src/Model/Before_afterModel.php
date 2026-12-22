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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Before_after\Administrator\Model;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnAdminModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Before_after\Extension\SafeContent;

class Before_afterModel extends AddOnAdminModel
{
    public function save($data)
    {
        if (is_array($data) && array_key_exists('value', $data)) {
            $data['value'] = SafeContent::data($data['value']);
        }

        return parent::save($data);
    }
}
