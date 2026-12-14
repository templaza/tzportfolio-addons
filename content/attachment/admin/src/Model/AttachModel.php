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

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Helper\AttachmentHelper;

/**
 * One attachment in the data manager: the edit form and its data.
 */
class AttachModel extends AddOnModel
{
    public $typeAlias       = 'com_tz_portfolio.content.attachment.attach';

    protected $plugin_type  = 'content';

    protected $addon_name   = 'attachment';

    public function getItem($pk = null){
        $pk     = (!empty($pk)) ? (int) $pk : (int) $this -> getState($this -> getName() . '.id');
        $table  = $this -> getTable();
        $addon  = AttachmentHelper::addon();
        $found  = $pk > 0 && $addon && $table -> load($pk) && (int) $table -> extension_id === (int) $addon -> id
            && $table -> element === AttachmentHelper::ELEMENT;

        $item   = AttachmentHelper::value($found ? $table -> value : null);

        $item -> id         = $found ? (int) $table -> id : 0;
        $item -> published  = $found ? (int) $table -> published : 1;
        $item -> content_id = $found && (int) $table -> content_id > 0 ? (int) $table -> content_id : '';

        return $item;
    }

    protected function loadFormData(){
        return $this -> getItem();
    }
}
