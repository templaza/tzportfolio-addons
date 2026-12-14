<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\View\Article;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\WebAsset\WebAssetManager;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Categories view class for the Category package.
 */
class HtmlView extends BaseHtmlView
{
    protected $state        = null;
    protected $item         = null;
    protected $params       = null;
    protected $audio        = null;
    protected $formDonate   = null;
    protected $return_page  = null;
    protected $formPaypal   = null;
    protected $ReturnPagePaypal   = null;
    protected $checkPaypal   = null;
    protected $fromPaypal   = null;
    protected $donated      = null;

    public function display($tpl = null){
        $model = $this->getModel();
        $this -> item       = $model -> getItem();
        $state              = $model -> getState();
        $params             = $state -> get('params');
        $this -> state      = $state;
        $this -> params     = $params;
        $this -> formDonate = $model -> getFormDonate();
        $this->return_page	= $model->getReturnPage();
        $this->formPaypal   = $model->getNewDonate();
        $this->donated      = $model->getDonated();
        $this->currency     = $model->getCurrency();

        parent::display($tpl);

    }
}
