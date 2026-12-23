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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\FormHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Site\Helper\LeadsHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/**
 * The "Request a quote" form of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $html = '';

    public function display($tpl = null)
    {
        $model   = $this->getModel();
        $article = $model->getItem();
        $options = LeadsHelper::params();

        if ($params = $model->getState('params')) {
            $options->merge($params);
        }

        if (!$article || empty($article->id) || !LeadsHelper::addon() || !(int) $options->get('leads_show', 1)) {
            return;
        }

        $id     = 'article-' . (int) $article->id;
        $action = Route::_(RouteHelper::getArticleRoute($article->slug ?? $article->id, $article->catid ?? 0, $article->language ?? 0), false);

        if (FormHelper::isSubmitted($id)) {
            FormHelper::answer($action, (object) [
                'id'         => (int) $article->id,
                'title'      => $article->title,
                'created_by' => (int) ($article->created_by ?? 0),
            ]);
        }

        $this->html = FormHelper::render($id, $action, (object) ['title' => $article->title], $options);

        parent::display($tpl);
    }
}
