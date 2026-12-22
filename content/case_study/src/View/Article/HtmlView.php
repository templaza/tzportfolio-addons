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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Case_study\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Case_study\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Shows the case study of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $data  = null;
    protected $style = 'columns';

    public function display($tpl = null)
    {
        $model   = $this->getModel();
        $article = $model->getItem();

        // The options of the add-on with those of the menu item and the article on top
        $addon   = AddonHelper::getPlugin('content', 'case_study');
        $options = new Registry($addon->params ?? null);
        $params  = $model->getState('params');

        if ($params instanceof Registry) {
            $options->merge($params);
        }

        if ($article && (int) $options->get('case_study_show', 1)) {
            $data = SafeContent::data($model->getAddonData());

            if (!SafeContent::isEmpty($data)) {
                $style       = (string) $options->get('case_study_style', 'columns');
                $this->data  = $data;
                $this->style = in_array($style, SafeContent::STYLES, true) ? $style : 'columns';

                $this->loadAssets();
            }
        }

        parent::display($tpl);
    }

    private function loadAssets(): void
    {
        $wa   = Factory::getApplication()->getDocument()->getWebAssetManager();
        $name = 'tzportfolio.content.case_study';
        $base = TZ_PortfolioUri::root() . '/add-ons/content/case_study/';

        if (!$wa->assetExists('style', $name)) {
            $wa->registerStyle($name, $base . 'css/style.css', ['version' => 'auto']);
        }

        $wa->useStyle($name);
    }
}
