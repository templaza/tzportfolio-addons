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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Before_after\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Before_after\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Shows the pairs of images of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $pairs    = [];
    protected $vertical = false;
    protected $columns  = 1;
    protected $labels   = true;

    public function display($tpl = null)
    {
        $model   = $this->getModel();
        $article = $model->getItem();

        // The options of the add-on with those of the menu item and the article on top
        $addon   = AddonHelper::getPlugin('content', 'before_after');
        $options = new Registry($addon->params ?? null);
        $params  = $model->getState('params');

        if ($params instanceof Registry) {
            $options->merge($params);
        }

        if ($article && (int) $options->get('before_after_show', 1)) {
            $this->pairs = SafeContent::complete(SafeContent::data($model->getAddonData()));

            if ($this->pairs) {
                $this->vertical = $options->get('before_after_direction', 'horizontal') === 'vertical';
                $this->columns  = max(1, min(3, (int) $options->get('before_after_columns', 1)));
                $this->labels   = (bool) (int) $options->get('before_after_labels', 1);

                $this->loadAssets();
            }
        }

        parent::display($tpl);
    }

    private function loadAssets(): void
    {
        $wa   = Factory::getApplication()->getDocument()->getWebAssetManager();
        $name = 'tzportfolio.content.before_after';
        $base = TZ_PortfolioUri::root() . '/add-ons/content/before_after/';

        if (!$wa->assetExists('style', $name)) {
            $wa->registerStyle($name, $base . 'css/style.css', ['version' => 'auto']);
        }

        $wa->useStyle($name);

        if (!$wa->assetExists('script', $name)) {
            $wa->registerScript($name, $base . 'js/before_after.js', ['version' => 'auto'], ['defer' => true]);
        }

        $wa->useScript($name);
    }
}
