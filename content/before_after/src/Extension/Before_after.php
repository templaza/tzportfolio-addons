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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Before_after\Extension;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

/**
 * Before / After add-on: pairs of images compared with a slider.
 */
class Before_after extends AddOn
{
    private const CONTEXTS = ['com_tz_portfolio.article', 'com_tz_portfolio.form'];

    protected $autoloadLanguage = true;

    /**
     * Stores the data of the form once TZ Portfolio has saved the article.
     */
    public function onAddOnAfterSave($context, $article, $isNew, $data)
    {
        if (!in_array($context, self::CONTEXTS, true) || !is_array($data)
            || !is_object($article) || (int) ($article->id ?? 0) < 1) {
            return;
        }

        $value = $data['content']['before_after'] ?? $this->_myFormDataBeforeSave['content']['before_after'] ?? null;
        $model = $value !== null && $this->addon ? $this->getModel('Before_after', 'Administrator') : null;

        if (!$model) {
            return;
        }

        $model->save([
            'extension_id' => (int) $this->addon->id,
            'element'      => 'before_after',
            'content_id'   => (int) $article->id,
            'published'    => 1,
            'value'        => $value,
        ]);
    }

    /**
     * Keeps the data of the form: the form of the article drops fields it does not know.
     */
    public function onContentValidateData($form, $data)
    {
        if (in_array($form->getName(), self::CONTEXTS, true) && is_array($data) && isset($data['content']['before_after'])) {
            $this->_myFormDataBeforeSave = ['content' => ['before_after' => SafeContent::data($data['content']['before_after'])]];
        }
    }

    // The data is saved by onAddOnAfterSave
    public function onContentAfterSave($context, $data, $isnew)
    {
    }

    public function onAddFormToArticleDescription($article = null)
    {
        return $this->__addFormToPosition($article);
    }
}
