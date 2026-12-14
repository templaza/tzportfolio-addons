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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Password\Site\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnController;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Password\Site\Helper\PasswordHelper;

defined('_JEXEC') or die;

/**
 * Receives the password form of a locked article.
 */
class PasswordController extends AddOnController
{
    public function login(){
        $app    = Factory::getApplication();
        $id     = $this -> input -> post -> getInt('id', 0);
        $item   = $this -> article($id);
        $return = PasswordHelper::returnUrl($this -> input -> post -> get('return', '', 'base64'), $item);

        AddonHelper::loadLanguage('password', 'content');

        if(strtoupper($this -> input -> getMethod()) !== 'POST' || !Session::checkToken('post')){
            $app -> enqueueMessage(Text::_('JINVALID_TOKEN_NOTICE'), 'warning');
        }elseif(!$item || !PasswordHelper::verify($id, $this -> input -> post -> get('password', '', 'raw'))){
            $app -> enqueueMessage(Text::_('TP_ADDON_CONTENT_PASSWORD_INVALID_PASSWORD_PROVIDED'), 'error');
        }else{
            PasswordHelper::unlock($id);
        }

        $app -> redirect($return);
    }

    /**
     * The published article the form belongs to.
     *
     * @param   integer  $id  The id of the article
     *
     * @return  object|null
     */
    protected function article($id){
        $id = (int) $id;

        if($id < 1){
            return null;
        }

        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('a.id', 'a.alias', 'a.language', 'm.catid')))
            -> from($db -> quoteName('#__tz_portfolio_content', 'a'))
            -> join('LEFT', $db -> quoteName('#__tz_portfolio_content_category_map', 'm'), 'm.contentid = a.id AND m.main = 1')
            -> where('a.id = :id')
            -> where('a.state = 1')
            -> bind(':id', $id, ParameterType::INTEGER);

        return $db -> setQuery($query, 0, 1) -> loadObject() ?: null;
    }
}
