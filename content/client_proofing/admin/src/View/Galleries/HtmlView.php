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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Administrator\View\Galleries;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * The list of galleries.
 */
class HtmlView extends BaseHtmlView
{
    protected $items;
    protected $state;
    protected $pagination;

    public function display($tpl = null)
    {
        $model            = $this->getModel();
        $this->items      = $model->getItems();
        $this->state      = $model->getState();
        $this->pagination = $model->getPagination();

        $toolbar = Factory::getApplication()->getDocument()->getToolbar();
        $toolbar->link('JTOOLBAR_NEW', 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id='
            . (int) $this->state->get('galleries.addon_id') . '&addon_view=gallery&layout=edit&return=galleries&id=0')
            ->icon('icon-new')
            ->buttonClass('btn btn-success');

        if ($this->items) {
            $toolbar->delete('addon_data.delete', 'JTOOLBAR_DELETE_FROM_TRASH')
                ->message('PLG_CONTENT_CLIENT_PROOFING_CONFIRM_DELETE')
                ->listCheck(true);
        }

        parent::display($tpl);
    }
}
