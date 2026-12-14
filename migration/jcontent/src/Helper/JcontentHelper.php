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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Site\Helper;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

defined('_JEXEC') or die;

/**
 * The queries of the migration that need no table class: what is still to migrate, and the history
 * (the table addon_meta: data_id is the id in TZ Portfolio, meta_id the id in Joomla).
 */
class JcontentHelper
{
    const KEY_ARTICLE   = '_migration_jcontent_article';
    const KEY_CATEGORY  = '_migration_jcontent_category';
    const KEY_TAG       = '_migration_jcontent_tag';

    const COMPONENT     = 'com_content';
    const TYPE_ALIAS    = 'com_content.article';

    /** Articles of one request */
    const BATCH         = 10;

    /** Ids of failed articles that one request can leave out */
    const MAX_SKIP      = 1000;

    const META_TABLE    = '#__tz_portfolio_addon_meta';

    /**
     * The history keys by type.
     *
     * @return  string[]
     */
    public static function keys()
    {
        return array('article' => self::KEY_ARTICLE, 'category' => self::KEY_CATEGORY, 'tag' => self::KEY_TAG);
    }

    /**
     * The options of a migration from a request.
     *
     * @param   mixed  $data  The posted values
     *
     * @return  array  category (Joomla category, 0 for all), state (null for all), author (0 for all),
     *                 target (category of TZ Portfolio, 0 to copy the Joomla categories), skip (Joomla ids)
     */
    public static function filters($data)
    {
        $data   = is_array($data) ? $data : array();
        $int    = static function($key) use ($data){
            return isset($data[$key]) && is_scalar($data[$key]) ? max(0, (int) $data[$key]) : 0;
        };
        $state  = isset($data['state']) && is_scalar($data['state']) ? trim((string) $data['state']) : '';
        $skip   = array();

        if(isset($data['skip']) && is_array($data['skip'])){
            foreach($data['skip'] as $id){
                if(is_scalar($id) && (int) $id > 0){
                    $skip[(int) $id]    = (int) $id;
                }
            }
        }

        return array(
            'category'  => $int('category'),
            'state'     => in_array($state, array('0', '1', '2', '-2'), true) ? (int) $state : null,
            'author'    => $int('author'),
            'target'    => $int('target'),
            'skip'      => array_slice(array_values($skip), 0, self::MAX_SKIP),
        );
    }

    /**
     * The query of the Joomla articles that are not migrated yet.
     *
     * @param   DatabaseInterface  $db
     * @param   integer            $addonId  The id of this add-on
     * @param   array              $filters  From filters()
     * @param   string             $select
     *
     * @return  \Joomla\Database\QueryInterface
     */
    public static function pending(DatabaseInterface $db, $addonId, array $filters, $select = 'c.*')
    {
        $addonId    = (int) $addonId;
        $key        = self::KEY_ARTICLE;
        $query      = $db -> getQuery(true)
            -> select($select)
            -> from($db -> quoteName('#__content', 'c'))
            -> where('NOT EXISTS (SELECT 1 FROM ' . $db -> quoteName(self::META_TABLE, 'm')
                . ' WHERE m.meta_id = c.id AND m.meta_key = :metakey AND (m.addon_id = 0 OR m.addon_id = :addonid))')
            -> bind(':metakey', $key)
            -> bind(':addonid', $addonId, ParameterType::INTEGER);

        if(!empty($filters['category'])){
            $category   = (int) $filters['category'];

            $query -> where('c.catid = :catid') -> bind(':catid', $category, ParameterType::INTEGER);
        }

        if(isset($filters['state']) && $filters['state'] !== null){
            $state  = (int) $filters['state'];

            $query -> where('c.state = :state') -> bind(':state', $state, ParameterType::INTEGER);
        }

        if(!empty($filters['author'])){
            $author = (int) $filters['author'];

            $query -> where('c.created_by = :author') -> bind(':author', $author, ParameterType::INTEGER);
        }

        if(!empty($filters['skip'])){
            $query -> whereNotIn('c.id', array_map('intval', $filters['skip']));
        }

        return $query;
    }

    /**
     * The number of Joomla articles that are not migrated yet.
     *
     * @return  integer
     */
    public static function total(DatabaseInterface $db, $addonId, array $filters)
    {
        return (int) $db -> setQuery(self::pending($db, $addonId, $filters, 'COUNT(*)')) -> loadResult();
    }

    /**
     * The next Joomla articles to migrate.
     *
     * @return  object[]
     */
    public static function items(DatabaseInterface $db, $addonId, array $filters, $limit = self::BATCH)
    {
        $query  = self::pending($db, $addonId, $filters) -> order('c.id ASC');

        return (array) $db -> setQuery($query, 0, max(1, (int) $limit)) -> loadObjectList();
    }

    /**
     * The id in TZ Portfolio that the history gives for a Joomla id.
     *
     * @return  integer  0 when there is none
     */
    public static function logged(DatabaseInterface $db, $addonId, $key, $metaId)
    {
        $addonId    = (int) $addonId;
        $metaId     = (int) $metaId;
        $key        = (string) $key;
        $query      = $db -> getQuery(true)
            -> select('m.data_id')
            -> from($db -> quoteName(self::META_TABLE, 'm'))
            -> where('m.meta_id = :metaid')
            -> where('m.meta_key = :metakey')
            -> where('(m.addon_id = 0 OR m.addon_id = :addonid)')
            -> order('m.id DESC')
            -> bind(':metaid', $metaId, ParameterType::INTEGER)
            -> bind(':metakey', $key)
            -> bind(':addonid', $addonId, ParameterType::INTEGER);

        return (int) $db -> setQuery($query, 0, 1) -> loadResult();
    }

    /**
     * Writes one line of history.
     */
    public static function log(DatabaseInterface $db, $addonId, $dataId, $metaId, $key)
    {
        $row    = (object) array(
            'addon_id'  => (int) $addonId,
            'data_id'   => (int) $dataId,
            'meta_id'   => (int) $metaId,
            'meta_key'  => (string) $key,
        );

        return $db -> insertObject(self::META_TABLE, $row);
    }

    /**
     * Removes the history of an item of TZ Portfolio that is deleted.
     */
    public static function forget(DatabaseInterface $db, $key, $dataId)
    {
        $key    = (string) $key;
        $dataId = (int) $dataId;
        $query  = $db -> getQuery(true)
            -> delete($db -> quoteName(self::META_TABLE))
            -> where($db -> quoteName('meta_key') . ' = :metakey')
            -> where($db -> quoteName('data_id') . ' = :dataid')
            -> bind(':metakey', $key)
            -> bind(':dataid', $dataId, ParameterType::INTEGER);

        $db -> setQuery($query) -> execute();
    }

    /**
     * Removes history lines of this add-on: the lines given, or all of them.
     *
     * @param   integer[]|null  $ids  Ids of history lines, or null for all
     *
     * @return  integer  The number of lines removed
     */
    public static function purge(DatabaseInterface $db, $addonId, $ids = null)
    {
        $addonId    = (int) $addonId;
        $query      = $db -> getQuery(true)
            -> delete($db -> quoteName(self::META_TABLE))
            -> where($db -> quoteName('addon_id') . ' = :addonid')
            -> whereIn($db -> quoteName('meta_key'), array_values(self::keys()), ParameterType::STRING)
            -> bind(':addonid', $addonId, ParameterType::INTEGER);

        if($ids !== null){
            $ids    = array_values(array_unique(array_filter(array_map('intval', (array) $ids))));

            if(!$ids){
                return 0;
            }

            $query -> whereIn($db -> quoteName('id'), $ids);
        }

        $db -> setQuery($query) -> execute();

        return (int) $db -> getAffectedRows();
    }

    /**
     * An alias that no article of the category uses yet: alias, alias-2, alias-3...
     *
     * @return  string
     */
    public static function alias(DatabaseInterface $db, $alias, $categoryId)
    {
        $alias      = (string) $alias;
        $categoryId = (int) $categoryId;
        $base       = $alias;
        $like       = addcslashes($base, '\\%_') . '%';
        $query      = $db -> getQuery(true)
            -> select('c.alias')
            -> from($db -> quoteName('#__tz_portfolio_content', 'c'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_content_category_map', 'm')
                . ' ON m.contentid = c.id AND m.main = 1 AND m.catid = :catid')
            -> where('c.alias LIKE :alias')
            -> bind(':catid', $categoryId, ParameterType::INTEGER)
            -> bind(':alias', $like);

        $used   = array_flip(array_map('strval', (array) $db -> setQuery($query) -> loadColumn()));

        if(!isset($used[$alias])){
            return $alias;
        }

        for($i = 2; $i < 100000; $i++){
            if(!isset($used[$base . '-' . $i])){
                return $base . '-' . $i;
            }
        }

        return $base . '-' . uniqid();
    }

    /**
     * The Joomla tags of a Joomla article.
     *
     * @return  object[]
     */
    public static function tags(DatabaseInterface $db, $articleId)
    {
        $articleId  = (int) $articleId;
        $type       = self::TYPE_ALIAS;
        $query      = $db -> getQuery(true)
            -> select('DISTINCT t.id, t.title, t.alias, t.published, t.description')
            -> from($db -> quoteName('#__contentitem_tag_map', 'm'))
            -> join('INNER', $db -> quoteName('#__tags', 't') . ' ON t.id = m.tag_id')
            -> where('m.content_item_id = :itemid')
            -> where('m.type_alias = :typealias')
            -> order('t.id ASC')
            -> bind(':itemid', $articleId, ParameterType::INTEGER)
            -> bind(':typealias', $type);

        return (array) $db -> setQuery($query) -> loadObjectList();
    }

    /**
     * The values of an article of TZ Portfolio from a Joomla article.
     *
     * @param   object    $item     A row of #__content
     * @param   string[]  $columns  The names of the columns of the content table of TZ Portfolio
     *
     * @return  array
     */
    public static function article($item, array $columns)
    {
        // Columns that belong to the copy, not to the original
        $own    = array('id', 'asset_id', 'attribs', 'images', 'catid', 'checked_out', 'checked_out_time',
            'groupid', 'type', 'media', 'template_id', 'priority', 'status');
        $row    = array();

        foreach($columns as $column){
            if(in_array($column, $own, true) || !property_exists($item, $column)){
                continue;
            }

            // Joomla 4 and later store an empty date as NULL: the table of TZ Portfolio fills in its own empty date
            $row[$column]   = $item -> $column === null ? '' : $item -> $column;
        }

        $row['id']      = 0;
        $row['type']    = 'none';
        $row['media']   = '{}';
        // An archived article becomes an unpublished one: TZ Portfolio has no archive
        $row['state']   = isset($row['state']) && (int) $row['state'] === 2 ? 0 : (int) ($row['state'] ?? 0);

        foreach(array('version', 'ordering', 'hits', 'access', 'featured', 'created_by', 'modified_by') as $number){
            if(array_key_exists($number, $row)){
                $row[$number]   = (int) $row[$number];
            }
        }

        return $row;
    }

    /**
     * The state of a category or a tag of TZ Portfolio from the Joomla state: published or not.
     *
     * @return  integer
     */
    public static function published($state)
    {
        return (int) $state === 1 ? 1 : 0;
    }
}
