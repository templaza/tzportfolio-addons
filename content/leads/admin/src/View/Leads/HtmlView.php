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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Administrator\View\Leads;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;

/**
 * The list of leads.
 */
class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $state;
    protected $pagination;
    protected $counts;

    public function display($tpl = null)
    {
        $model            = $this->getModel();
        $this->items      = $model->getItems();
        $this->state      = $model->getState();
        $this->pagination = $model->getPagination();
        $this->counts     = $model->getCounts();

        $toolbar = Factory::getApplication()->getDocument()->getToolbar();

        if ($this->items) {
            $toolbar->delete('addon_data.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
                ->message('JGLOBAL_CONFIRM_DELETE')
                ->listCheck(true);
            $toolbar->link('PLG_CONTENT_LEADS_EXPORT', 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id='
                . (int) $this->state->get('leads.addon_id') . '&addon_view=leads&addon_task=leads.export&' . Session::getFormToken() . '=1')
                ->icon('icon-download');
        }

        parent::display($tpl);
    }
}
