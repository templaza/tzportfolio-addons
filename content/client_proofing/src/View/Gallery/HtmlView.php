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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\View\Gallery;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;

/**
 * The page of the client: the photos, or the reason why they are not shown.
 */
class HtmlView extends BaseHtmlView
{
    public $gallery;
    public $gate  = '';
    public $error = '';

    protected $title  = '';
    protected $site   = '';
    protected $logo   = '';
    protected $theme  = 'light';
    protected $accent = '';
    protected $files  = '';

    public function display($tpl = null)
    {
        $params       = GalleryHelper::params();
        $this->site   = (string) Factory::getApplication()->get('sitename');
        $this->title  = $this->gallery ? $this->gallery->title : Text::_('PLG_CONTENT_CLIENT_PROOFING_TITLE');
        $this->theme  = $params->get('proofing_theme') === 'dark' ? 'dark' : 'light';
        $this->accent = preg_match('/^#[0-9a-f]{3,8}$/i', (string) $params->get('proofing_accent')) ? $params->get('proofing_accent') : '#c2255c';
        $this->files  = Uri::root(true) . '/components/com_tz_portfolio/add-ons/content/client_proofing/';
        $logo         = (string) HTMLHelper::_('cleanImageURL', (string) $params->get('proofing_logo', ''))->url;
        $this->logo   = $logo === '' || preg_match('#^(?:https?:)?//#i', $logo) ? $logo : Uri::root(true) . '/' . ltrim($logo, '/');

        parent::display($tpl);
    }

    /**
     * The version of a file, so a browser does not keep an old one after an update.
     */
    protected function file(string $path): string
    {
        $file = dirname(__DIR__, 3) . '/' . $path;

        return $this->files . $path . '?' . (is_file($file) ? filemtime($file) : '1');
    }
}
