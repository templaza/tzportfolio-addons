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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Navigation\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Shows the links to the previous and the next article.
 */
class HtmlView extends BaseHtmlView
{
    protected $row  = null;

    public function display($tpl = null){
        $row    = $this -> getModel() -> getNavigation();

        $this -> row    = $row && ($row -> prev !== '' || $row -> next !== '') ? $row : null;

        if($this -> row){
            $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

            if(!$wa -> assetExists('style', 'tzportfolio.content.navigation')){
                $wa -> registerStyle('tzportfolio.content.navigation', TZ_PortfolioUri::root()
                    . '/add-ons/content/navigation/css/style.css', array('version' => 'auto'));
            }
            $wa -> useStyle('tzportfolio.content.navigation');
        }

        parent::display($tpl);
    }
}
