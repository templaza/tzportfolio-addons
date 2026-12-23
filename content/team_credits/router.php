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
 * Short addresses for the pages of the add-on: the page of a person ends with "5-anna-berg".
 */
class PlgTZ_PortfolioContentTeam_creditsRouter implements RouterInterface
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
        $segments = [];

        if (($query['addon_view'] ?? '') === 'person' && !empty($query['id'])) {
            $segments[] = str_replace(':', '-', (string) $query['id']);
            unset($query['addon_view'], $query['id']);
        } elseif (($query['addon_view'] ?? '') === 'team') {
            unset($query['addon_view']);
        }

        return $segments;
    }

    public function parse(&$segments)
    {
        if (!$segments) {
            return ['addon_view' => 'team'];
        }

        if (count($segments) === 1 && preg_match('/^(\d+)(?:[-:]|$)/', reset($segments), $match)) {
            $segments = [];

            return ['addon_view' => 'person', 'id' => (int) $match[1]];
        }

        return [];
    }
}
