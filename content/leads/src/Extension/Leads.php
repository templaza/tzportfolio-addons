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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

/**
 * Leads add-on: visitors ask for a quote on the page of a project, and every request is kept
 * in the data manager with a status and notes.
 */
class Leads extends AddOn
{
    protected $autoloadLanguage = true;

    // The view adds its own buttons: a lead is never written by hand
    protected $data_manager     = ['addon_view' => 'leads', 'toolbar' => false];

    // There is no data to save with an article, and a lead outlives its article
    public function onContentAfterSave($context, $data, $isnew)
    {
    }

    public function onContentAfterDelete($context, $table)
    {
    }
}
