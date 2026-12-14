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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Navigation\Site\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnItemModel;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

class ArticleModel extends AddOnItemModel
{
    /**
     * The previous and the next article of the article shown, in the order of the listing.
     *
     * @return  object|false  With prev, prev_label, next and next_label (empty strings when there is none)
     */
    public function getNavigation(){
        $app    = Factory::getApplication();
        $row    = $this -> getItem();

        if(!$row || empty($row -> id) || $app -> getInput() -> getBool('print')){
            return false;
        }

        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $user       = $app -> getIdentity();
        $params     = $this -> getState('params');
        $now        = Factory::getDate() -> toSql();
        $nullDate   = $db -> getNullDate();
        $state      = (int) $row -> state;
        $canPublish = $user -> authorise('core.edit.state', 'com_tz_portfolio.article.' . (int) $row -> id);

        // Blog-like menu items keep the order in orderby_sec, the others in orderby
        $order  = (string) ($params -> get('orderby_sec') !== null ? $params -> get('orderby_sec', '') : $params -> get('orderby', ''));

        switch((string) $params -> get('order_date')){
            case 'modified':
                $date   = 'CASE WHEN a.modified = ' . $db -> quote($nullDate) . ' THEN a.created ELSE a.modified END';
                break;
            case 'published':
                $date   = 'CASE WHEN a.publish_up = ' . $db -> quote($nullDate) . ' THEN a.created ELSE a.publish_up END';
                break;
            default:
                $date   = 'a.created';
        }

        $orders = array(
            'date'      => $date,
            'rdate'     => $date . ' DESC',
            'alpha'     => 'a.title',
            'ralpha'    => 'a.title DESC',
            'hits'      => 'a.hits',
            'rhits'     => 'a.hits DESC',
            'order'     => 'a.ordering',
            'author'    => 'a.created_by_alias, u.name',
            'rauthor'   => 'a.created_by_alias DESC, u.name DESC',
        );

        // The categories to look in: the main one, or the secondary ones too
        $catIds     = array((int) $row -> catid);
        $secondary  = (bool) $params -> get('navigation_article_in', 0);

        if($secondary && !empty($row -> second_categories)){
            foreach((array) $row -> second_categories as $category){
                if(is_object($category) && isset($category -> id)){
                    $catIds[]   = (int) $category -> id;
                }
            }
        }

        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('a.id', 'a.title', 'a.alias', 'a.language', 'm.catid')))
            -> from($db -> quoteName('#__tz_portfolio_content', 'a'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_content_category_map', 'm'),
                'm.contentid = a.id' . ($secondary ? '' : ' AND m.main = 1'))
            -> where('a.state = :state')
            -> whereIn('m.catid', array_values(array_unique($catIds)))
            -> where('(a.publish_up IS NULL OR a.publish_up = :nullUp OR a.publish_up <= :nowUp)')
            -> where('(a.publish_down IS NULL OR a.publish_down = :nullDown OR a.publish_down >= :nowDown)')
            -> bind(':state', $state, ParameterType::INTEGER)
            -> bind(':nullUp', $nullDate)
            -> bind(':nowUp', $now)
            -> bind(':nullDown', $nullDate)
            -> bind(':nowDown', $now)
            -> order($orders[$order] ?? 'a.ordering');

        if(in_array($order, array('author', 'rauthor'), true)){
            $query -> join('LEFT', $db -> quoteName('#__users', 'u'), 'u.id = a.created_by');
        }

        if(!$canPublish){
            $query -> whereIn('a.access', $user -> getAuthorisedViewLevels());
        }

        if($app -> isClient('site') && $app -> getLanguageFilter()){
            $query -> whereIn('a.language', array($app -> getLanguage() -> getTag(), '*'), ParameterType::STRING);
        }

        // Keyed by id: an article in two of the categories is listed once
        $list       = $db -> setQuery($query) -> loadObjectList('id') ?: array();
        $ids        = array_keys($list);
        $rows       = array_values($list);
        $location   = array_search((int) $row -> id, array_map('intval', $ids), true);
        $titles     = (bool) $params -> get('navigation_display', 0);
        $result     = (object) array('prev' => '', 'prev_label' => '', 'next' => '', 'next_label' => '');

        if($location === false){
            return $result;
        }

        foreach(array('prev' => $location - 1, 'next' => $location + 1) as $key => $index){
            if(!isset($rows[$index])){
                continue;
            }

            $article    = $rows[$index];
            $slug       = $article -> alias !== '' ? $article -> id . ':' . $article -> alias : $article -> id;

            $result -> {$key}               = Route::_(RouteHelper::getArticleRoute($slug, $article -> catid, $article -> language));
            $result -> {$key . '_label'}    = $titles ? $article -> title : Text::_($key == 'prev' ? 'JPREV' : 'JNEXT');
        }

        return $result;
    }
}
