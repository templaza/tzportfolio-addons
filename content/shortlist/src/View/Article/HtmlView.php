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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\Helper\ShortlistHelper;

/**
 * The button on the page of a project.
 */
class HtmlView extends BaseHtmlView
{
    protected $html = '';

    public function display($tpl = null)
    {
        $model   = $this->getModel();
        $article = $model->getItem();
        $options = ShortlistHelper::params();

        if ($params = $model->getState('params')) {
            $options->merge($params);
        }

        if (!$article || empty($article->id) || !(int) $options->get('shortlist_show', 1)) {
            return;
        }

        ShortlistHelper::loadAssets();
        $this->html = ShortlistHelper::button((int) $article->id, (string) $article->title, 'article');

        parent::display($tpl);
    }
}
