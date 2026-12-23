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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

/**
 * Team & Credits add-on: who did what in a project. The people are managed in the data manager,
 * each has a page with all projects.
 */
class Team_credits extends AddOn
{
    private const CONTEXTS = ['com_tz_portfolio.article', 'com_tz_portfolio.form'];

    protected $autoloadLanguage = true;

    protected $data_manager     = ['addon_view' => 'people'];

    /**
     * Stores the data of the form once TZ Portfolio has saved the article.
     */
    public function onAddOnAfterSave($context, $article, $isNew, $data)
    {
        if (!in_array($context, self::CONTEXTS, true) || !is_array($data)
            || !is_object($article) || (int) ($article->id ?? 0) < 1) {
            return;
        }

        $value = $data['content']['team_credits'] ?? $this->_myFormDataBeforeSave['content']['team_credits'] ?? null;
        $model = $value !== null && $this->addon ? $this->getModel('Team_credits', 'Administrator') : null;

        if (!$model) {
            return;
        }

        $model->save([
            'extension_id' => (int) $this->addon->id,
            'element'      => 'team_credits',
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
        if (in_array($form->getName(), self::CONTEXTS, true) && is_array($data) && isset($data['content']['team_credits'])) {
            $this->_myFormDataBeforeSave = ['content' => ['team_credits' => SafeContent::data($data['content']['team_credits'])]];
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
