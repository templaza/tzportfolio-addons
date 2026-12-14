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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Site\Helper\JcontentHelper;

defined('_JEXEC') or die;

/**
 * Joomla Content migration add-on: copies the articles of the Content component of Joomla,
 * with their categories and tags, into TZ Portfolio.
 */
class Jcontent extends AddOn
{
    protected $autoloadLanguage = true;

    // The default buttons of the data manager (New, Delete) have no meaning here
    protected $data_manager     = array('addon_view' => 'dashboard', 'toolbar' => false);

    public function getDataMenu(): array
    {
        return array(
            'dashboard' => Text::_('PLG_MIGRATION_JCONTENT_DASHBOARD'),
            'migrate'   => Text::_('PLG_MIGRATION_JCONTENT_MIGRATE'),
        );
    }

    // This add-on stores nothing with an article
    public function onContentAfterSave($context, $data, $isnew){}

    /**
     * Forgets the history of an article, a category or a tag of TZ Portfolio that is deleted,
     * so its Joomla original can be migrated again.
     */
    public function onContentAfterDelete($context, $table){
        $keys   = array(
            'com_tz_portfolio.article'  => JcontentHelper::KEY_ARTICLE,
            'com_tz_portfolio.form'     => JcontentHelper::KEY_ARTICLE,
            'com_tz_portfolio.category' => JcontentHelper::KEY_CATEGORY,
            'com_tz_portfolio.tag'      => JcontentHelper::KEY_TAG,
        );

        if(!isset($keys[$context]) || !is_object($table) || empty($table -> id)){
            return;
        }

        try{
            JcontentHelper::forget(Factory::getContainer() -> get(DatabaseInterface::class), $keys[$context], (int) $table -> id);
        }catch(\RuntimeException $e){
            // The history is only a record: a failure must not stop the delete
        }
    }
}
