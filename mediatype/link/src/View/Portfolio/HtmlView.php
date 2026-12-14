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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Link\Site\View\Portfolio;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Link\Site\Helper\LinkHelper;

/**
 * Shows the link of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $link     = null;
    protected $intro    = '';

    public function display($tpl = null){
        $model  = $this -> getModel();

        $this -> params = $model -> getState('params');
        $this -> item   = $model -> getItem();
        $this -> link   = null;
        $this -> intro  = '';

        if($this -> item && isset($this -> item -> media -> link)){
            $this -> link   = LinkHelper::prepare($this -> item -> media -> link);
        }

        if($this -> link){
            $this -> intro  = LinkHelper::intro($this -> item, $this -> params);

            LinkHelper::useAssets();
        }

        parent::display($tpl);
    }
}
