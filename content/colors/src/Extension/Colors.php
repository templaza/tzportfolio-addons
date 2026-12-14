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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Colors\Extension;

use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Colors\Site\Helper\ColorsHelper;

defined('_JEXEC') or die;

/**
 * Colors add-on: the color palette of the image of an article, made when the article is saved.
 */
class Colors extends AddOn
{
    protected $autoloadLanguage = true;

    /**
     * The palette above the information of an article in the listings and the modules.
     * On the article page the palette is the Colors block of the layout.
     */
    public function onBeforeDisplayAdditionInfo($context, &$article, $params, $page = 0, $layout = 'default', $module = null){
        list($extension, $vName)    = array_pad(explode('.', (string) $context, 2), 2, '');

        if(!is_object($article) || empty($article -> id) || $vName == 'article'){
            return null;
        }

        $options    = ColorsHelper::options($this -> params, $params);

        if(!(int) $options -> get('show_cat_colors', 0) && !(int) $options -> get('show_cat_aco', 0)){
            return null;
        }

        // Every listing uses the Article view of the add-on with its listing layout
        return $this -> _getViewHtml('com_tz_portfolio.article', $article, $params, 'listing');
    }

    // The add-on has no form of its own in the article form
    public function onContentAfterSave($context, $data, $isnew){}

    /**
     * Makes the palette from the image of the article.
     */
    public function onAddOnAfterSave($context, $article, $isNew, $data = array()){
        if(($context != 'com_tz_portfolio.article' && $context != 'com_tz_portfolio.form')
            || !is_object($article) || empty($article -> id)){
            return;
        }

        try{
            $file   = ColorsHelper::imageFile($article -> type ?? '', $article -> media ?? null);
            $colors = $file !== '' ? ColorsHelper::extract($file, ColorsHelper::limit($this -> params)) : array();

            ColorsHelper::save($article -> id, $colors);
        }catch(\Throwable $e){
            // The palette is an extra: an image that cannot be read must not stop the save
        }
    }

    public function onContentAfterDelete($context, $table){
        if(($context == 'com_tz_portfolio.article' || $context == 'com_tz_portfolio.form')
            && is_object($table) && !empty($table -> id)){
            ColorsHelper::save($table -> id, array());
        }
    }
}
