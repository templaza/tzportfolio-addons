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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\Controller;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnController;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\Helper\ShortlistHelper;

/**
 * Gives the script the cards of the projects in the list.
 */
class ShortlistController extends AddOnController
{
    public function items(): void
    {
        $projects = ShortlistHelper::projects(SafeContent::ids($this->input->get->getString('ids', '')));

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'private, no-store', true);
        $this->app->setHeader('X-Robots-Tag', 'noindex', true);
        $this->app->sendHeaders();
        echo json_encode([
            'ids'   => array_column($projects, 'id'),
            'title' => $projects ? ShortlistHelper::title($projects) : '',
            'html'  => ShortlistHelper::cards($projects),
        ]);
        $this->app->close();
    }
}
