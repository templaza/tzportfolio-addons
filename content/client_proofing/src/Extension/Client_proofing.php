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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

/**
 * Client Proofing add-on: a private page where a client chooses photos. The galleries are made in
 * the data manager and have nothing to do with the articles.
 */
class Client_proofing extends AddOn
{
    protected $autoloadLanguage = true;

    // The view adds its own buttons
    protected $data_manager     = ['addon_view' => 'galleries', 'toolbar' => false];

    // A gallery is only shown on its own page
    public function onContentDisplayArticleView($context, &$article, $params, $page = 0, $layout = null)
    {
        return '';
    }

    public function onContentAfterSave($context, $data, $isnew)
    {
    }

    public function onContentAfterDelete($context, $table)
    {
    }
}
