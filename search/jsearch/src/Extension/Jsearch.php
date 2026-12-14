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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Search\Jsearch\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\RouteHelper;

defined('_JEXEC') or die;

/**
 * JSearch add-on: the articles of TZ Portfolio in the results of the Search component of Joomla
 * (com_search, an extension that is installed apart from Joomla since Joomla 4).
 */
class Jsearch extends AddOn
{
    protected $autoloadLanguage = true;

    /** The search area of this add-on */
    const AREA  = 'tz_portfolio_content';

    /** Words of a search that reach the query */
    const MAX_WORDS = 20;

    /**
     * The areas that can be chosen in the search form.
     *
     * @return  array
     */
    public function onContentSearchAreas()
    {
        return array(self::AREA => 'PLG_SEARCH_JSEARCH_TZ_PORTFOLIO_ARTICLES');
    }

    /**
     * The words of a search.
     *
     * @param   string  $text    The text typed
     * @param   string  $phrase  exact, all or any
     *
     * @return  string[]
     */
    public static function words($text, $phrase = '')
    {
        $text   = trim(preg_replace('/\s+/u', ' ', (string) $text) ?? '');

        if($text === ''){
            return array();
        }

        if($phrase == 'exact'){
            return array($text);
        }

        return array_slice(array_values(array_unique(explode(' ', $text))), 0, self::MAX_WORDS);
    }

    /**
     * A word as a LIKE pattern: the wildcards of the word are taken as plain characters.
     *
     * @return  string
     */
    public static function pattern($word)
    {
        return '%' . addcslashes((string) $word, '\\%_') . '%';
    }

    /**
     * The order of the results.
     *
     * @return  string
     */
    public static function order($ordering)
    {
        switch($ordering){
            case 'oldest':
                return 'a.created ASC, a.id ASC';
            case 'popular':
                return 'a.hits DESC, a.id ASC';
            case 'alpha':
                return 'a.title ASC, a.id ASC';
            case 'category':
                return 'c.title ASC, a.title ASC, a.id ASC';
            case 'newest':
            default:
                return 'a.created DESC, a.id ASC';
        }
    }

    /**
     * The limit of the add-on options.
     *
     * @return  integer  0 to 1000
     */
    public function limit()
    {
        return max(0, min(1000, (int) $this -> params -> get('search_limit', 50)));
    }

    /**
     * Says whether one of the words is in the text of a result once the HTML is taken out,
     * so a word that is only in a tag or an attribute is no match.
     *
     * @return  boolean
     */
    public static function matches($row, array $words)
    {
        foreach(array('title', 'text', 'metadesc', 'metakey') as $field){
            $plain  = html_entity_decode(strip_tags((string) ($row -> $field ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            foreach($words as $word){
                if($word !== '' && mb_stripos($plain, $word, 0, 'UTF-8') !== false){
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The articles of TZ Portfolio for a search of com_search.
     *
     * @param   string  $text      The text typed
     * @param   string  $phrase    exact, all or any
     * @param   string  $ordering  newest, oldest, popular, alpha or category
     * @param   mixed   $areas     The areas chosen, or null for all
     *
     * @return  array
     */
    public function onContentSearch($text, $phrase = '', $ordering = '', $areas = null)
    {
        if(is_array($areas) && !in_array(self::AREA, $areas, true)){
            return array();
        }

        $words  = self::words($text, $phrase);
        $limit  = $this -> limit();

        if(!count($words) || $limit < 1){
            return array();
        }

        $app    = Factory::getApplication();
        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $query  = $db -> getQuery(true);
        $groups = array_map('intval', (array) $app -> getIdentity() -> getAuthorisedViewLevels());
        $now    = Factory::getDate() -> toSql();
        $null   = $db -> getNullDate();
        $nullDown   = $null;
        $nowDown    = $now;
        $wheres = array();

        foreach($words as $i => $word){
            $likes  = array();

            // One parameter for each column: a name is not used twice in a query
            foreach(array('title', 'introtext', 'fulltext', 'metakey', 'metadesc') as $j => $column){
                $name       = ':word' . (int) $i . '_' . (int) $j;
                $pattern    = self::pattern($word);
                $likes[]    = 'a.' . $db -> quoteName($column) . ' LIKE ' . $name;

                $query -> bind($name, $pattern, ParameterType::STRING);
                unset($pattern);
            }

            $wheres[]   = '(' . implode(' OR ', $likes) . ')';
        }

        $query -> select('a.id, a.alias, a.title AS title, a.metadesc, a.metakey, a.created AS created, a.introtext, a.fulltext')
            -> select('c.id AS catid, c.title AS section, m.main')
            -> from($db -> quoteName('#__tz_portfolio_content', 'a'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_content_category_map', 'm') . ' ON m.contentid = a.id')
            -> join('INNER', $db -> quoteName('#__tz_portfolio_categories', 'c') . ' ON c.id = m.catid')
            -> where('(' . implode($phrase == 'all' ? ' AND ' : ' OR ', $wheres) . ')')
            -> where('a.state = 1')
            -> where('c.published = 1')
            -> whereIn('a.access', $groups)
            -> whereIn('c.access', $groups)
            -> where('(a.publish_up IS NULL OR a.publish_up = :nullup OR a.publish_up <= :nowup)')
            -> where('(a.publish_down IS NULL OR a.publish_down = :nulldown OR a.publish_down >= :nowdown)')
            -> bind(':nullup', $null)
            -> bind(':nowup', $now)
            -> bind(':nulldown', $nullDown)
            -> bind(':nowdown', $nowDown)
            -> order(self::order($ordering) . ', m.main DESC');

        if($app -> isClient('site') && $app -> getLanguageFilter()){
            $languages  = array($app -> getLanguage() -> getTag(), '*');

            $query -> whereIn('a.language', $languages, ParameterType::STRING)
                -> whereIn('c.language', $languages, ParameterType::STRING);
        }

        try{
            // An article is in the list once for each of its categories: more rows than the limit are read
            $rows   = $db -> setQuery($query, 0, $limit * 4) -> loadObjectList();
        }catch(\RuntimeException $e){
            return array();
        }

        // One row for each article: the row of its main category when there is one
        $articles   = array();

        foreach((array) $rows as $row){
            if(!isset($articles[$row -> id]) || (!$articles[$row -> id] -> main && $row -> main)){
                // The place in the list stays that of the first row of the article
                $articles[$row -> id]   = $row;
            }
        }

        if($ordering == 'category'){
            uasort($articles, static function($a, $b){
                return strcasecmp((string) $a -> section, (string) $b -> section)
                    ?: strcasecmp((string) $a -> title, (string) $b -> title) ?: ($a -> id <=> $b -> id);
            });
        }

        $results    = array();

        foreach($articles as $row){
            $row -> text    = $row -> introtext . ' ' . $row -> fulltext;

            if(!self::matches($row, $words)){
                continue;
            }

            $slug   = $row -> alias !== '' ? $row -> id . ':' . $row -> alias : $row -> id;

            $row -> href        = RouteHelper::getArticleRoute($slug, (int) $row -> catid);
            $row -> browsernav  = 2;

            unset($row -> introtext, $row -> fulltext, $row -> main);

            $results[]  = $row;

            if(count($results) >= $limit){
                break;
            }
        }

        return $results;
    }
}
