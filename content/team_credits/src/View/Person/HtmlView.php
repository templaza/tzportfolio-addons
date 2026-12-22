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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\View\Person;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper\TeamHelper;

/**
 * The page of a person with all projects.
 */
class HtmlView extends BaseHtmlView
{
    protected $person;
    protected $projects = [];
    protected $links    = [];
    protected $team     = '';

    public function display($tpl = null)
    {
        $id     = Factory::getApplication()->getInput()->getInt('id');
        $people = $id > 0 ? TeamHelper::people([$id]) : [];

        if (!isset($people[$id])) {
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }

        $this->person   = $people[$id];
        $this->projects = TeamHelper::projects($id)[$id] ?? [];
        $this->links    = $this->person->links !== '' ? explode("\n", $this->person->links) : [];
        $this->team     = TeamHelper::hasTeamPage() ? TeamHelper::teamUrl() : '';

        TeamHelper::loadStyle();
        $this->prepareDocument();

        parent::display($tpl);
    }

    private function prepareDocument(): void
    {
        $app  = Factory::getApplication();
        $site = rtrim(Uri::getInstance()->toString(['scheme', 'host', 'port']), '/');
        $url  = $site . TeamHelper::personUrl($this->person);

        $this->setDocumentTitle($this->person->name);
        $app->getPathway()->addItem($this->person->name);

        $doc  = $this->getDocument();
        $text = trim((string) preg_replace('/\s+/u', ' ', $this->person->bio));
        $doc->setDescription($text !== '' ? mb_strimwidth($text, 0, 160, '…') : trim($this->person->name . ', ' . $this->person->job, ', '));
        $doc->addHeadLink($url, 'canonical');

        // Who this is, for search engines
        $photo = $this->person->photo !== '' ? SafeContent::imageData($this->person->photo)['src'] : '';
        $data  = array_filter([
            '@context' => 'https://schema.org',
            '@type'    => 'Person',
            'name'     => $this->person->name,
            'jobTitle' => $this->person->job,
            'image'    => $photo !== '' && !preg_match('#^(?:https?:)?//#i', $photo) ? $site . $photo : $photo,
            'url'      => $url,
            'sameAs'   => $this->links,
        ]);
        $doc->getWebAssetManager()->addInlineScript(
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP),
            ['name' => 'inline.tzportfolio.content.team_credits'],
            ['type' => 'application/ld+json']
        );
    }
}
