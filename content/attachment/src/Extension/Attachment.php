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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Extension;

use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

defined('_JEXEC') or die;

/**
 * Attachment add-on: files that visitors can download from an article.
 * The files are managed in the data manager of the add-on.
 */
class Attachment extends AddOn
{
    protected $autoloadLanguage = true;

    protected $data_manager     = array('addon_view' => 'attaches');

    /**
     * The attachments of an article in the modules. On the article page the list is the
     * Attachment block of the layout.
     */
    public function onContentBeforeDisplay($context, &$article, $params, $page = 0, $layout = 'default'){
        list($extension)    = explode('.', (string) $context);

        if(($extension != 'module' && $extension != 'modules') || !is_object($article) || empty($article -> id)){
            return '';
        }

        if($params instanceof Registry && !(int) $params -> get('attachment_show', 1)){
            return '';
        }

        // The modules use the Article view of the add-on
        return (string) $this -> _getViewHtml('com_tz_portfolio.article', $article, $params, 'default');
    }

    // The files are saved in the data manager, not with the article
    public function onContentAfterSave($context, $data, $isnew){}

    public function onContentAfterDelete($context, $table){}
}
