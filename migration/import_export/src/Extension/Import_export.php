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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper\SourceHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

/**
 * Import / Export add-on: articles as a CSV file, and the items of SP Simple Portfolio.
 */
class Import_export extends AddOn
{
    protected $autoloadLanguage = true;

    // The default buttons of the data manager (New, Delete) have no meaning here
    protected $data_manager     = ['addon_view' => 'export', 'toolbar' => false];

    public function getDataMenu(): array
    {
        return [
            'export' => Text::_('PLG_MIGRATION_IMPORT_EXPORT_EXPORT'),
            'import' => Text::_('PLG_MIGRATION_IMPORT_EXPORT_IMPORT'),
            'simple' => Text::_('PLG_MIGRATION_IMPORT_EXPORT_SIMPLE'),
        ];
    }

    // This add-on stores nothing with an article
    public function onContentAfterSave($context, $data, $isnew)
    {
    }

    /**
     * Forgets where a deleted article came from, so the item can be imported again.
     */
    public function onContentAfterDelete($context, $table)
    {
        if (!in_array($context, ['com_tz_portfolio.article', 'com_tz_portfolio.form'], true) || !is_object($table) || empty($table->id)) {
            return;
        }

        try {
            SourceHelper::forget(Factory::getContainer()->get(DatabaseInterface::class), (int) $table->id);
        } catch (\RuntimeException $e) {
            // The history is only a record: a failure must not stop the delete
        }
    }
}
