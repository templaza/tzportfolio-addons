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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Site\Helper\CharityHelper;

/**
 * Countdown, progress and donation form of a cause on its article page.
 */
class HtmlView extends BaseHtmlView
{
    protected $item         = null;
    protected $params       = null;
    protected $addonId      = 0;
    protected $currency     = null;
    protected $goal         = 0;
    protected $donated      = array('countDonate' => 0, 'sumDonate' => 0.0);
    protected $event        = array('has' => false, 'running' => true, 'end' => 0, 'remaining' => 0);
    protected $showEvent    = false;
    protected $showDonate   = false;

    public function display($tpl = null){
        $model  = $this -> getModel();
        $params = $model -> getState('params');
        $item   = $model -> getItem();

        $this -> item   = $item;
        $this -> params = $params;

        if($item && isset($item -> id) && $params){
            $itemParams = isset($item -> params) && is_object($item -> params) ? $item -> params : $params;

            $this -> addonId    = $model -> getAddonId();
            $this -> event      = CharityHelper::getEvent($itemParams);
            $this -> showEvent  = $this -> event['has'] && $this -> event['running'] && $params -> get('show_article_events', 0);
            $this -> showDonate = $this -> event['running'] && $params -> get('show_article_donate', 0);

            if($this -> showDonate){
                $goal   = $itemParams -> get('tz_crt_goal_money');

                $this -> goal       = max(0, (float) ($goal !== null && $goal !== '' ? $goal : $params -> get('tz_crt_goal_money', 0)));
                $this -> currency   = $model -> getCurrency();
                $this -> donated    = $model -> getDonated();

                // An article without a goal and without donations is not a cause
                $this -> showDonate = $this -> goal > 0 || $this -> donated['countDonate'] > 0;
            }
            if($this -> showEvent || $this -> showDonate){
                CharityHelper::useAssets($params, true);
            }
        }

        parent::display($tpl);
    }
}
