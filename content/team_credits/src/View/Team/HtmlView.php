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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\View\Team;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper\TeamHelper;

/**
 * The page with all people.
 */
class HtmlView extends BaseHtmlView
{
    protected $people   = [];
    protected $projects = [];
    protected $heading  = '';
    protected $columns  = 3;

    public function display($tpl = null)
    {
        $app    = Factory::getApplication();
        $params = $app->getParams();
        $active = $app->getMenu()->getActive();
        $own    = $active && ($active->query['addon_view'] ?? '') === 'team';
        $title  = $own ? (string) $params->get('page_title', $active->title) : Text::_('PLG_CONTENT_TEAM_CREDITS_TEAM');

        $this->people   = array_filter(TeamHelper::people(), static fn($person) => $person->listed);
        $this->projects = array_map('count', TeamHelper::projects());
        $this->columns  = max(2, min(4, (int) TeamHelper::params()->get('team_credits_columns', 3)));
        $this->heading  = !$own || (int) $params->get('show_page_heading', 1) ? (string) ($own ? ($params->get('page_heading') ?: $title) : $title) : '';

        $this->setDocumentTitle($title);

        if ($own && $params->get('menu-meta_description')) {
            $this->getDocument()->setDescription($params->get('menu-meta_description'));
        }

        TeamHelper::loadStyle();

        parent::display($tpl);
    }
}
