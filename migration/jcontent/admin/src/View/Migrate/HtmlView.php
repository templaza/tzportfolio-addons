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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Administrator\View\Migrate;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * The form that starts the migration.
 */
class HtmlView extends BaseHtmlView
{
    protected $addonId;
    protected $total;
    protected $authors;
    protected $categories;
    protected $joomlaCategories;

    public function display($tpl = null){
        $model  = $this -> getModel();

        $this -> addonId            = Factory::getApplication() -> getInput() -> getInt('addon_id');
        $this -> total              = $model -> getTotal();
        $this -> authors            = $model -> getAuthors();
        $this -> categories         = $model -> getCategories();
        $this -> joomlaCategories   = $model -> getJoomlaCategories();

        parent::display($tpl);
    }
}
