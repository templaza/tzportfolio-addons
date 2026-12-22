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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Administrator\View\Simple;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper\ColumnsHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Site\Helper\SourceHelper;

/**
 * The import of SP Simple Portfolio.
 */
class HtmlView extends BaseHtmlView
{
    protected $found = false;
    protected $total = 0;
    protected $fields = [];
    protected $action = '';

    public function display($tpl = null)
    {
        $this->action = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_view=simple&addon_id='
            . Factory::getApplication()->getInput()->getInt('addon_id');
        $db          = Factory::getContainer()->get(DatabaseInterface::class);
        $this->found = SourceHelper::exists($db);

        if ($this->found) {
            $this->total  = SourceHelper::total($db);
            $this->fields = array_filter(ColumnsHelper::fields($db), static fn($field) => in_array($field->type, ['text', 'url'], true));
        }

        parent::display($tpl);
    }
}
