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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Pricing_content\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\WebAsset\WebAssetManager;
use Psr\Container\ContainerInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

defined('_JEXEC') or die;

/**
 * Pricing Content add-on: price boxes in columns for the article page.
 */
class Pricing_content extends AddOn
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
        $value = $data['content']['pricing_content'] ?? $this->_myFormDataBeforeSave['content']['pricing_content'] ?? null;
        if ($value === null) return;
        $model = $this->getModel('Pricing_content', 'Administrator');
        if (!$model || !$this->addon) return;
        $model->save([
            'extension_id'=>(int) $this->addon->id,
            'element'=>'pricing_content',
            'content_id'=>(int) $article->id,
            'published'=>1,
            'value'=>SafeContent::data($value),
        ]);
    }

    public function onContentValidateData($form, $data)
    {
        if (in_array($form->getName(), ['com_tz_portfolio.article', 'com_tz_portfolio.form'], true)
            && is_array($data) && isset($data['content']['pricing_content'])) {
            $this->_myFormDataBeforeSave = ['content'=>['pricing_content'=>SafeContent::data($data['content']['pricing_content'])]];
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
}
