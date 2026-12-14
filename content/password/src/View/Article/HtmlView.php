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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Password\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Password\Site\Helper\PasswordHelper;

/**
 * Shows the message of a locked article, with the password form (layout default) or alone (layout message).
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $locked   = false;
    protected $message  = '';
    protected $action   = '';
    protected $return   = '';
    protected $fieldId  = '';

    private static int $instance = 0;

    public function display($tpl = null){
        $this -> item   = $this -> get('Item');
        $this -> params = $this -> get('State') -> get('params');
        $this -> locked = $this -> item && !empty($this -> item -> id) && PasswordHelper::isLocked($this -> item -> id);

        if($this -> locked){
            $this -> message    = trim((string) ($this -> params ? $this -> params -> get('ado_ct_password_msg_protection', '') : ''));

            if($this -> message === '' && $this -> params){
                $this -> message    = trim((string) $this -> params -> get('password_message_protect', ''));
            }

            $this -> action     = Uri::root(true) . '/index.php?option=com_tz_portfolio&view=addon&addon_id='
                . PasswordHelper::addonId() . '&addon_task=password.login';
            $this -> return     = base64_encode(Uri::getInstance() -> toString(array('path', 'query')));
            $this -> fieldId    = 'tz-password-' . (int) $this -> item -> id . '-' . ++self::$instance;

            $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

            if(!$wa -> assetExists('style', 'tzportfolio.content.password')){
                $wa -> registerStyle('tzportfolio.content.password', TZ_PortfolioUri::root()
                    . '/add-ons/content/password/css/style.css', array('version' => 'auto'));
            }
            $wa -> useStyle('tzportfolio.content.password');
        }

        parent::display($tpl);
    }
}
