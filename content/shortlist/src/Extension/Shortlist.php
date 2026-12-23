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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Extension;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Shortlist\Site\Helper\ShortlistHelper;

/**
 * Shortlist add-on: visitors keep projects they like and ask for a quote about all of them.
 * The list is kept in the browser of the visitor, not on the server.
 */
class Shortlist extends AddOn
{
    private const LISTS = ['com_tz_portfolio.portfolio', 'com_tz_portfolio.date', 'com_tz_portfolio.search', 'modules.mod_tz_portfolio'];

    protected $autoloadLanguage = true;

    /**
     * The button of a project in a list.
     */
    public function onContentDisplayListView($context, &$article, $params, $page = 0, $layout = 'default', $module = null)
    {
        $style = (string) ShortlistHelper::params()->get('shortlist_listing', 'image');

        if ($style === '0' || !in_array($context, self::LISTS, true) || empty($article->id)) {
            return '';
        }

        ShortlistHelper::loadAssets();

        return ShortlistHelper::button((int) $article->id, (string) $article->title, $style === 'text' ? 'text' : 'image');
    }

    // There is no data to save or delete with an article
    public function onContentAfterSave($context, $data, $isnew)
    {
    }

    public function onContentAfterDelete($context, $table)
    {
    }
}
