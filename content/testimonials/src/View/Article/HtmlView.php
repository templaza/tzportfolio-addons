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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Site\Helper\TestimonialsHelper;

/**
 * Shows the testimonials of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $html = '';

    public function display($tpl = null)
    {
        $model   = $this->getModel();
        $article = $model->getItem();
        $addon   = TestimonialsHelper::addon();
        $options = new Registry($addon->params ?? null);
        $params  = $model->getState('params');

        if ($params instanceof Registry) {
            $options->merge($params);
        }

        if ($article && !empty($article->id) && (int) $options->get('testimonials_show', 1)) {
            $items = TestimonialsHelper::items([
                'article' => (int) $article->id,
                'order'   => (string) $options->get('testimonials_order', 'ordering'),
            ]);

            $this->html = TestimonialsHelper::render($items, [
                'style'   => (string) $options->get('testimonials_style', 'grid'),
                'columns' => (int) $options->get('testimonials_columns', 2),
                'rating'  => (int) $options->get('testimonials_rating', 1),
            ]);
        }

        parent::display($tpl);
    }
}
