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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Administrator\View\Export;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * The options of the CSV file.
 */
class HtmlView extends BaseHtmlView
{
    protected $categories = [];
    protected $total = 0;
    protected $action = '';

    public function display($tpl = null)
    {
        $this->action = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_view=export&addon_id='
            . Factory::getApplication()->getInput()->getInt('addon_id');
        $model            = $this->getModel();
        $this->categories = $model->getCategories();
        $this->total      = $model->getTotal();

        parent::display($tpl);
    }
}
