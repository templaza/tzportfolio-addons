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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Site\Helper\TeamHelper;

/**
 * The credits of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $credits = [];
    protected $heading = '';
    protected $style   = 'cards';

    public function display($tpl = null)
    {
        $model   = $this->getModel();
        $article = $model->getItem();
        $options = TeamHelper::params();

        // The options of the menu item and the article on top of those of the add-on
        if ($params = $model->getState('params')) {
            $options->merge($params);
        }

        if (!$article || empty($article->id) || !(int) $options->get('team_credits_show', 1)
            || !$this->credits = TeamHelper::credits((int) $article->id)) {
            return;
        }

        $this->style   = $options->get('team_credits_style') === 'list' ? 'list' : 'cards';
        $this->heading = SafeContent::text($options->get('team_credits_heading'));
        TeamHelper::loadStyle();

        parent::display($tpl);
    }
}
