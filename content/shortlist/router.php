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

defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterInterface;

/**
 * A short address for the page of the add-on.
 */
class PlgTZ_PortfolioContentShortlistRouter implements RouterInterface
{
    public function __construct($app = null, $menu = null)
    {
    }

    public function preprocess($query)
    {
        return $query;
    }

    public function build(&$query)
    {
        if (($query['addon_view'] ?? '') === 'shortlist') {
            unset($query['addon_view']);
        }

        return [];
    }

    public function parse(&$segments)
    {
        return $segments ? [] : ['addon_view' => 'shortlist'];
    }
}
