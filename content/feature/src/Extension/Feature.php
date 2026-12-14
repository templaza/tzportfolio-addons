<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Feature\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\WebAsset\WebAssetManager;
use Psr\Container\ContainerInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

defined('_JEXEC') or die;

/**
 * Feature add-on: a grid of feature boxes (icon, image, heading or divider) for the article page.
 */
class Feature extends AddOn
{
    protected $autoloadLanguage = true;

    // Portfolio 4 dispatches this event after its article and category mappings are saved.
    public function onAddOnAfterSave($context, $article, $isNew, $data)
    {
        if (!in_array($context, ['com_tz_portfolio.article', 'com_tz_portfolio.form'], true)
            || !is_object($article) || (int) ($article->id ?? 0) < 1
            || !is_array($data)) {
            return;
        }
        $value = $data['content']['feature'] ?? $this->_myFormDataBeforeSave['content']['feature'] ?? null;
        if ($value === null) return;
        $model = $this->getModel('Feature', 'Administrator');
        if (!$model || !$this->addon) return;
        $model->save([
            'extension_id'=>(int) $this->addon->id,
            'element'=>'feature',
            'content_id'=>(int) $article->id,
            'published'=>1,
            'value'=>SafeContent::data($value),
        ]);
    }

    public function onContentValidateData($form, $data)
    {
        if (in_array($form->getName(), ['com_tz_portfolio.article', 'com_tz_portfolio.form'], true)
            && is_array($data) && isset($data['content']['feature'])) {
            $this->_myFormDataBeforeSave = ['content'=>['feature'=>SafeContent::data($data['content']['feature'])]];
        }
    }

    // The inherited legacy handler caches unfiltered data and runs before Portfolio's own event.
    public function onContentAfterSave($context, $data, $isnew)
    {
    }

    public function onAddFormToArticleDescription($article = null){
        $position   = $this -> __addFormToPosition($article);
        return $position;
    }

    /**
     * The feature boxes under an article in the listings and modules, when the option asks for them.
     */
    public function onAfterDisplayAdditionInfo($context, &$article, $params, $page = 0, $layout = 'default', $module = null)
    {
        list($extension, $vName) = array_pad(explode('.', (string) $context, 2), 2, '');

        if ($vName === 'article' || !is_object($article) || empty($article->id)) {
            return null;
        }

        $options = clone $this->params;

        if ($params instanceof \Joomla\Registry\Registry) {
            $options->merge($params);
        }

        // In a module the options given are those of the module: the choice made in the article goes on top
        if (!empty($article->attribs)) {
            $options->merge(new \Joomla\Registry\Registry($article->attribs));
        }

        if (!(int) $options->get('cat_feature_content_show', 0)) {
            return null;
        }

        // Every listing uses the Article view of the add-on with its listing layout
        return $this->_getViewHtml('com_tz_portfolio.article', $article, $params, 'listing');
    }
}
