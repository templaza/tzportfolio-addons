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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Site\View\Article;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Site\Helper\ViewerHelper;

/**
 * The viewer on the page of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $item   = null;
    protected $params = null;
    protected $viewer = null;
    protected $poster = '';

    public function display($tpl = null)
    {
        $model        = $this->getModel();
        $this->params = $model->getState('params');
        $this->item   = $model->getItem();
        $this->viewer = ViewerHelper::prepare($this->item->media->viewer3d ?? null);
        $this->poster = ViewerHelper::poster($this->item->media ?? null, (string) $this->params->get('mt_image_size', 'o'));

        if ($this->viewer) {
            ViewerHelper::loadAssets();
        }

        $app = Factory::getApplication();

        // The image of the page when somebody shares it. A module can show another article in the same page.
        if ($this->poster !== '' && $app->getInput()->getCmd('view') === 'article' && $app->getInput()->getInt('id') === (int) $this->item->id) {
            $url = rtrim(Uri::root(), '/') . substr(ViewerHelper::url($this->poster), \strlen(Uri::root(true)));

            $app->getDocument()->setMetaData('og:image', $url, 'property');
            $app->getDocument()->setMetaData('twitter:image', $url);
        }

        parent::display($tpl);
    }
}
