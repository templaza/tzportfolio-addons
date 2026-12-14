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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnDataController;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Site\Helper\JcontentHelper;

/**
 * The history of the migration.
 */
class DashboardController extends AddOnDataController
{
    protected $default_view = 'dashboard';

    /**
     * Removes lines of the history: the lines checked, or all of them. The articles, categories and tags
     * that were migrated stay; their Joomla originals can then be migrated again.
     */
    public function purge()
    {
        $this -> checkToken();

        $addonId    = (int) ($this -> addon -> id ?? 0);
        $return     = Route::_('index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . $addonId
            . '&addon_view=dashboard', false);

        if(!$addonId || !$this -> app -> getIdentity() -> authorise('core.manage', 'com_tz_portfolio')
            || !$this -> app -> getIdentity() -> authorise('core.delete', 'com_tz_portfolio')){
            $this -> setRedirect($return, Text::_('JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED'), 'error');

            return false;
        }

        $all    = $this -> input -> post -> getInt('purge_all', 0) === 1;
        $ids    = $all ? null : $this -> input -> post -> get('cid', array(), 'array');

        if(!$all && !$ids){
            $this -> setRedirect($return, Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST'), 'warning');

            return false;
        }

        try{
            $count  = JcontentHelper::purge(\Joomla\CMS\Factory::getContainer() -> get(\Joomla\Database\DatabaseInterface::class),
                $addonId, $ids);
        }catch(\RuntimeException $e){
            $this -> setRedirect($return, $e -> getMessage(), 'error');

            return false;
        }

        $this -> setRedirect($return, Text::plural('PLG_MIGRATION_JCONTENT_N_HISTORY_PURGED', $count));

        return true;
    }
}
