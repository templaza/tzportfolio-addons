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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\Path;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Helper\CharityHelper;

defined('_JEXEC') or die;

/**
 * Charity Add-On
 */
class Charity extends AddOn
{
    public function onAfterDisplayAdditionInfo($context, &$article, $params, $page = 0, $layout = 'default', $module = null)
    {
        list($extension, $vName) = explode('.', $context);
        $item = $article;

        if ($extension == 'module' || $extension == 'modules') {
            if ($path = $this->getModuleLayout($this->_type, $this->_name, $extension, $vName, $layout)) {
                // Display html
                ob_start();
                include $path;
                $html = ob_get_contents();
                ob_end_clean();
                $html = trim($html);
                return $html;
            }
        } elseif (in_array($context, array('com_tz_portfolio.portfolio', 'com_tz_portfolio.date'
        , 'com_tz_portfolio.featured', 'com_tz_portfolio.tags', 'com_tz_portfolio.users'))){
            // Every listing shows the cause the same way: with the Portfolio view of the add-on
            if($html = $this -> _getViewHtml('com_tz_portfolio.portfolio', $item, $params)){
                return $html;
            }
        }
    }

    /**
     * A list of projects can get more items later ("Load more", infinite scroll, filters). Load the
     * assets with the page, so the countdown of a cause that comes later runs too.
     */
    public function onAlwaysLoadDocument($context)
    {
        if (!in_array($context, array('com_tz_portfolio.portfolio', 'com_tz_portfolio.date'
            , 'com_tz_portfolio.featured', 'com_tz_portfolio.tags', 'com_tz_portfolio.users'), true)) {
            return;
        }

        $events = (int) $this->params->get('show_cat_events', 1);

        if ($events || (int) $this->params->get('show_cat_donate', 1)) {
            CharityHelper::useAssets($this->params, (bool) $events);
        }
    }

    public function getDataManager(): array
    {
        return [
            'addon_view' => 'currencies'
        ];
    }

    public function getDataMenu(): array
    {
        AddonHelper::loadLanguage($this -> _name, $this -> _type);
        $this->data_menu = array(
            'currencies' => Text::_('COM_TZ_PORTFOLIO_CHARITY_CURRENCY_MANAGER'),
            'amounts'   => Text::_('COM_TZ_PORTFOLIO_CHARITY_AMOUNT_MANAGER'),
            'donates' => Text::_('COM_TZ_PORTFOLIO_CHARITY_DONATION_MANAGER'),
        );
        return parent::getDataMenu();
    }
}