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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Comment\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

/**
 * Reads the comment systems. Disqus works in the browser only (no API key on the server);
 * JComments and Komento are called when they are installed.
 */
class CommentHelper
{
    const TYPES     = array('disqus', 'jcomment', 'komento');
    const COMPONENT = 'com_tz_portfolio';

    /**
     * The comment system chosen. The Facebook comments plugin was closed by Facebook
     * in February 2026: articles that still have this value show no comments.
     *
     * @param   object  $params  The options (Registry)
     *
     * @return  string  One of TYPES, or an empty string
     */
    public static function type($params){
        $type   = strtolower(trim((string) $params -> get('comment_type', 'disqus')));

        return in_array($type, self::TYPES, true) ? $type : '';
    }

    /**
     * The shortname of the Disqus forum, or an empty string when it is not a valid one.
     *
     * @param   mixed  $value  The shortname typed
     *
     * @return  string
     */
    public static function shortname($value){
        $value  = strtolower(trim((string) $value));

        return preg_match('/^[a-z0-9][a-z0-9-]{0,62}$/D', $value) ? $value : '';
    }

    /**
     * The identifier of the Disqus thread of an article (the same as in older versions).
     *
     * @param   string   $shortname  The shortname of the forum
     * @param   integer  $id         The id of the article
     *
     * @return  string
     */
    public static function identifier($shortname, $id){
        return $shortname . '-' . (int) $id;
    }

    /**
     * The absolute address of an article.
     *
     * @param   object  $item  The article
     *
     * @return  string
     */
    public static function url($item){
        $url    = isset($item -> fullLink) ? (string) $item -> fullLink : '';

        if($url === '' && !empty($item -> id)){
            $slug   = $item -> slug ?? ($item -> id . (!empty($item -> alias) ? ':' . $item -> alias : ''));
            $url    = Route::_(RouteHelper::getArticleRoute($slug, $item -> catid ?? 0, $item -> language ?? 0),
                false, Route::TLS_IGNORE, true);
        }

        $url    = html_entity_decode($url, ENT_QUOTES, 'UTF-8');

        if($url !== '' && !preg_match('#^https?://#i', $url)){
            $url    = Uri::getInstance() -> toString(array('scheme', 'host', 'port')) . '/' . ltrim($url, '/');
        }

        return $url;
    }

    /**
     * The number of comments of an article from JComments or Komento.
     *
     * @param   string  $type  jcomment or komento
     * @param   object  $item  The article
     *
     * @return  integer|null  Null when the comment system is not installed
     */
    public static function count($type, $item){
        $id = (int) ($item -> id ?? 0);

        try{
            if($type == 'jcomment' && self::loadJComments() && method_exists('JComments', 'getCommentsCount')){
                return (int) \JComments::getCommentsCount($id, self::COMPONENT);
            }

            if($type == 'komento'){
                if(class_exists('KT') && method_exists('KT', 'model') && ($model = \KT::model('Comments'))){
                    return (int) $model -> getCount(self::COMPONENT, $id);
                }
                if(class_exists('Komento') && method_exists('Komento', 'getModel') && ($model = \Komento::getModel('comments'))){
                    return (int) $model -> getCount(self::COMPONENT, $id);
                }
            }
        }catch(\Throwable $e){
            // A problem of the comment extension must not break the page
        }

        return null;
    }

    /**
     * The comments of an article from JComments or Komento.
     *
     * @param   string  $type     jcomment or komento
     * @param   string  $context  The context of the page (com_tz_portfolio.article)
     * @param   object  $item     The article
     * @param   object  $params   The options of the article
     *
     * @return  string|null  Null when the comment system is not installed
     */
    public static function comments($type, $context, $item, $params){
        try{
            if($type == 'jcomment' && self::loadJComments() && method_exists('JComments', 'showComments')){
                return (string) \JComments::showComments((int) $item -> id, self::COMPONENT, (string) ($item -> title ?? ''));
            }

            if($type == 'komento' && ($plugin = PluginHelper::getPlugin('content', 'komento'))){
                PluginHelper::importPlugin('content', 'komento');

                if(class_exists('plgContentKomento')){
                    $instance   = new \plgContentKomento(Factory::getApplication() -> getDispatcher(), array(
                        'type' => 'content', 'name' => 'komento', 'params' => new Registry($plugin -> params)));

                    if(method_exists($instance, 'onContentAfterDisplay')){
                        return (string) $instance -> onContentAfterDisplay($context, $item, $params);
                    }
                }
            }
        }catch(\Throwable $e){
            // A problem of the comment extension must not break the page
        }

        return null;
    }

    protected static function loadJComments(){
        if(!class_exists('JComments')){
            $file   = JPATH_SITE . '/components/com_jcomments/jcomments.php';

            if(is_file($file)){
                require_once $file;
            }
        }

        return class_exists('JComments');
    }
}
