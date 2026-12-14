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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Password\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/**
 * The password of an article: reading, saving, checking and the unlocked state of a visitor.
 *
 * The password is kept as typed (like the post password of other systems), so an editor can read it
 * again in the article form. It is a password shared with visitors, not the password of an account.
 */
class PasswordHelper
{
    /** The element of the rows in #__tz_portfolio_addon_data */
    const ELEMENT   = 'content_password';

    /** The permission to read protected articles without the password */
    const ACTION    = 'addon.content.password.read';

    /** The prefix of the session entries of unlocked articles */
    const SESSION   = 'com_tz_portfolio.addon.content.password.article.';

    protected static $passwords = array();

    /**
     * The id of this add-on.
     *
     * @return  integer
     */
    public static function addonId(){
        static $id  = null;

        if($id === null){
            $addon  = AddonHelper::getPlugin('content', 'password');
            $id     = $addon && isset($addon -> id) ? (int) $addon -> id : 0;
        }

        return $id;
    }

    /**
     * The password of an article.
     *
     * @param   integer  $articleId  The id of the article
     *
     * @return  string  An empty string when the article has no password
     */
    public static function getPassword($articleId){
        $articleId  = (int) $articleId;

        if($articleId < 1){
            return '';
        }

        if(!array_key_exists($articleId, self::$passwords)){
            $db         = Factory::getContainer() -> get(DatabaseInterface::class);
            $element    = self::ELEMENT;
            $folder     = 'content';
            $name       = 'password';
            $query      = $db -> getQuery(true)
                -> select($db -> quoteName('ad.value'))
                -> from($db -> quoteName('#__tz_portfolio_addon_data', 'ad'))
                -> join('INNER', $db -> quoteName('#__tz_portfolio_extensions', 'e'), 'e.id = ad.extension_id')
                -> where('e.folder = :folder')
                -> where('e.element = :name')
                -> where('ad.element = :element')
                -> where('ad.content_id = :id')
                -> bind(':folder', $folder)
                -> bind(':name', $name)
                -> bind(':element', $element)
                -> bind(':id', $articleId, ParameterType::INTEGER);

            self::$passwords[$articleId]    = (string) $db -> setQuery($query, 0, 1) -> loadResult();
        }

        return self::$passwords[$articleId];
    }

    /**
     * Whether an article has a password.
     *
     * @param   integer  $articleId  The id of the article
     *
     * @return  boolean
     */
    public static function hasPassword($articleId){
        return self::getPassword($articleId) !== '';
    }

    /**
     * The value kept in the session for an unlocked article. It changes with the password,
     * so a new password locks the article again for everybody.
     *
     * @param   string  $password  The password
     *
     * @return  string
     */
    public static function fingerprint($password){
        return hash('sha256', 'tz_portfolio.password:' . $password);
    }

    /**
     * Whether an article is locked for the current visitor.
     *
     * @param   integer  $articleId  The id of the article
     *
     * @return  boolean
     */
    public static function isLocked($articleId){
        $articleId  = (int) $articleId;
        $password   = self::getPassword($articleId);

        if($password === ''){
            return false;
        }

        $app    = Factory::getApplication();
        $user   = $app -> getIdentity();

        if($user && $user -> authorise(self::ACTION, 'com_tz_portfolio.article.' . $articleId)){
            return false;
        }

        $stored = $app -> getSession() -> get(self::SESSION . $articleId);

        return !is_string($stored) || !hash_equals(self::fingerprint($password), $stored);
    }

    /**
     * Checks the password a visitor typed.
     *
     * @param   integer  $articleId  The id of the article
     * @param   string   $typed      The password typed
     *
     * @return  boolean
     */
    public static function verify($articleId, $typed){
        $password   = self::getPassword($articleId);

        return $password !== '' && is_string($typed) && hash_equals($password, $typed);
    }

    /**
     * Unlocks an article for the current visitor.
     *
     * @param   integer  $articleId  The id of the article
     *
     * @return  void
     */
    public static function unlock($articleId){
        $articleId  = (int) $articleId;
        $password   = self::getPassword($articleId);

        if($password !== ''){
            Factory::getApplication() -> getSession() -> set(self::SESSION . $articleId, self::fingerprint($password));
        }
    }

    /**
     * Saves the password of an article. An empty password removes the protection.
     *
     * @param   integer  $articleId  The id of the article
     * @param   string   $password   The password
     *
     * @return  void
     */
    public static function save($articleId, $password){
        $articleId  = (int) $articleId;
        $addonId    = self::addonId();
        $password   = (string) $password;

        if($articleId < 1 || $addonId < 1){
            return;
        }

        self::delete($articleId);

        if($password !== ''){
            $db     = Factory::getContainer() -> get(DatabaseInterface::class);
            $row    = (object) array(
                'extension_id'  => $addonId,
                'element'       => self::ELEMENT,
                'value'         => $password,
                'content_id'    => $articleId,
                'published'     => 1,
            );

            $db -> insertObject('#__tz_portfolio_addon_data', $row);
        }

        self::$passwords[$articleId]    = $password;
    }

    /**
     * Removes the password of an article.
     *
     * @param   integer  $articleId  The id of the article
     *
     * @return  void
     */
    public static function delete($articleId){
        $articleId  = (int) $articleId;
        $addonId    = self::addonId();

        if($articleId < 1 || $addonId < 1){
            return;
        }

        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $element    = self::ELEMENT;
        $query      = $db -> getQuery(true)
            -> delete($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = :element')
            -> where($db -> quoteName('content_id') . ' = :id')
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':element', $element)
            -> bind(':id', $articleId, ParameterType::INTEGER);

        $db -> setQuery($query) -> execute();

        self::$passwords[$articleId]    = '';
    }

    /**
     * The address to go back to after the password form: only an address of this site.
     *
     * @param   string  $encoded  The base64 value of the form
     * @param   object  $item     The article (id, alias, catid, language), for the fallback
     *
     * @return  string
     */
    public static function returnUrl($encoded, $item = null){
        $url    = is_string($encoded) && $encoded !== '' ? base64_decode($encoded, true) : '';

        if(is_string($url) && $url !== '' && !preg_match('/[\x00-\x1f\\\\]/', $url) && strpos($url, '//') !== 0
            && Uri::isInternal($url)){
            return $url;
        }

        if(is_object($item) && !empty($item -> id)){
            $slug   = $item -> id . (!empty($item -> alias) ? ':' . $item -> alias : '');

            return Route::_(RouteHelper::getArticleRoute($slug, $item -> catid ?? 0, $item -> language ?? 0), false);
        }

        return Uri::base();
    }

    /**
     * A list of ids from a multiple select option.
     *
     * @param   mixed  $value  The value of the option
     *
     * @return  integer[]
     */
    public static function ids($value){
        if(is_string($value) && $value !== '' && $value[0] === '['){
            $value  = json_decode($value, true);
        }

        $ids    = array();

        foreach((array) $value as $id){
            if(is_scalar($id) && (int) $id > 0){
                $ids[]  = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * A list of names from a multiple select option.
     *
     * @param   mixed  $value    The value of the option
     * @param   array  $default  The names used when the option was never saved
     *
     * @return  string[]
     */
    public static function names($value, array $default = array()){
        if($value === null){
            return $default;
        }

        if(is_string($value) && $value !== '' && $value[0] === '['){
            $value  = json_decode($value, true);
        }

        $names  = array();

        foreach((array) $value as $name){
            if(is_string($name) && preg_match('/^[a-z_]{1,40}$/D', $name)){
                $names[]    = $name;
            }
        }

        return array_values(array_unique($names));
    }
}
