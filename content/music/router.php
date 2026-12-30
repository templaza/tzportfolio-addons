<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper;
defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterInterface;

/**
 * The songbook is reached by its menu item. A song is opened with ?song=its-alias, so nothing is added to the address.
 */
class PlgTZ_PortfolioContentMusicRouter implements RouterInterface
{
    public function __construct($app = null, $menu = null){
    }

    public function preprocess($query){
        return $query;
    }

    public function build(&$query){
        if(($query['addon_view'] ?? '') === 'songbook'){
            unset($query['addon_view']);
        }

        return array();
    }

    public function parse(&$segments){
        return $segments ? array() : array('addon_view' => 'songbook');
    }
}
