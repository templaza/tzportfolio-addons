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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Administrator\View\Testimonial;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * The form of a testimonial.
 */
class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $action;

    public function display($tpl = null)
    {
        $model = $this->getModel();

        $this->form   = $model->getForm();
        $this->action = $model->getActionLink();

        parent::display($tpl);
    }
}
