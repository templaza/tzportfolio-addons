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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Administrator\View\Lead;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * One lead with its status and the notes.
 */
class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;
    protected $action;

    public function display($tpl = null)
    {
        $model        = $this->getModel();
        $this->form   = $model->getForm();
        $this->item   = $model->getItem();
        $this->action = $model->getActionLink();

        $toolbar = Factory::getApplication()->getDocument()->getToolbar();

        if ($this->item->id) {
            $toolbar->save('addon_data.save');
        }

        $toolbar->cancel('addon_data.cancel', Text::_('JTOOLBAR_CLOSE'));

        parent::display($tpl);
    }
}
