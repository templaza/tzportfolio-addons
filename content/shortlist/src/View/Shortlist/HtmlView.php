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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\View\Shortlist;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\FormHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\Helper\ShortlistHelper;

/**
 * The page with the list. The script fills it with the list of this browser; a shared link
 * (?ids=7,3) shows the projects of the link.
 */
class HtmlView extends BaseHtmlView
{
    protected $heading  = '';
    protected $projects = [];
    protected $shared   = false;
    protected $form     = '';

    public function display($tpl = null)
    {
        $app    = Factory::getApplication();
        $params = $app->getParams();
        $active = $app->getMenu()->getActive();
        $own    = $active && ($active->query['addon_view'] ?? '') === 'shortlist';
        $title  = $own ? (string) $params->get('page_title', $active->title) : Text::_('PLG_CONTENT_SHORTLIST_TITLE');
        $form   = ShortlistHelper::hasForm();

        if ($form && FormHelper::isSubmitted('shortlist')) {
            $this->answer();
        }

        $this->heading  = !$own || (int) $params->get('show_page_heading', 1) ? (string) ($own ? ($params->get('page_heading') ?: $title) : $title) : '';
        $this->projects = ShortlistHelper::projects(SafeContent::ids($app->getInput()->get->getString('ids', '')));
        $this->shared   = (bool) $this->projects;

        ShortlistHelper::loadAssets();
        $this->setDocumentTitle($title);

        if ($this->shared) {
            $this->getDocument()->setMetaData('robots', 'noindex, nofollow');
        }

        if ($form) {
            $this->form = FormHelper::render('shortlist', ShortlistHelper::url(), (object) [
                'title'  => $this->projects ? ShortlistHelper::title($this->projects) : '',
                'hidden' => ['tz_shortlist' => implode(',', array_column($this->projects, 'id'))],
            ]);
        }

        parent::display($tpl);
    }

    /**
     * Stores a request about the projects of the list as a lead.
     */
    private function answer(): void
    {
        $projects = ShortlistHelper::projects(SafeContent::ids(Factory::getApplication()->getInput()->post->getString('tz_shortlist', '')));
        $site     = rtrim(Uri::getInstance()->toString(['scheme', 'host', 'port']), '/');

        FormHelper::answer(ShortlistHelper::url(), (object) [
            // One project: the lead belongs to it. More: they are only in the text
            'id'     => count($projects) === 1 ? $projects[0]->id : 0,
            'title'  => $projects ? ShortlistHelper::title($projects) : Text::_('PLG_CONTENT_SHORTLIST_TITLE'),
            'source' => 'shortlist',
            'fields' => [
                Text::_('PLG_CONTENT_SHORTLIST_PROJECTS') => implode("\n", array_map(static fn($project) => $project->title . ': ' . $site . $project->link, $projects)),
            ],
        ]);
    }
}
