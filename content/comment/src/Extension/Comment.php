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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Comment\Extension;

use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

defined('_JEXEC') or die;

/**
 * Comment add-on: the comments of Disqus, JComments or Komento on the article page
 * and the number of comments in the listings.
 */
class Comment extends AddOn
{
    protected $autoloadLanguage = true;

    /**
     * The two blocks of the Layout Builder: the number of comments and the comments.
     *
     * @return  array
     */
    public function onAddContentType(){
        return array(
            (object) array(
                'text'  => Text::_('PLG_CONTENT_COMMENT_COUNT_TITLE'),
                'value' => $this -> _name . ':count',
            ),
            (object) array(
                'text'  => Text::_('PLG_CONTENT_COMMENT_TITLE'),
                'value' => $this -> _name,
            ),
        );
    }

    /**
     * The number of comments under an article in the listings and in the modules.
     */
    public function onAfterDisplayAdditionInfo($context, &$article, &$params, $page = 0, $layout = 'default', $module = null){
        list($extension, $vName)    = array_pad(explode('.', (string) $context, 2), 2, '');

        if(!is_object($article) || empty($article -> id) || $vName == 'article'){
            return null;
        }

        $merged = clone $this -> params;

        if($params instanceof Registry){
            $merged -> merge($params);
        }

        // Modules have their own option, the listings use the option of the category and the article
        $show   = ($extension == 'module' || $extension == 'modules')
            ? $merged -> get('show_comment_count', 1) : $merged -> get('show_cat_comment_count', 1);

        if(!(int) $show){
            return null;
        }

        // Every listing uses the Article view of the add-on with its count layout
        return $this -> _getViewHtml('com_tz_portfolio.article', $article, $params, 'count');
    }
}
