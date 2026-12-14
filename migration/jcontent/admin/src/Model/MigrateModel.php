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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Table\ArticleTable;
use TemPlaza\Component\TZ_Portfolio\Administrator\Table\CategoryTable;
use TemPlaza\Component\TZ_Portfolio\Administrator\Table\TagTable;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Site\Helper\JcontentHelper;

/**
 * Copies Joomla articles, with their categories and tags, into TZ Portfolio.
 */
class MigrateModel extends BaseDatabaseModel
{
    const EXTENSION = 'com_tz_portfolio';

    /** Categories and tags of TZ Portfolio found for a Joomla id during this request */
    protected $found    = array('category' => array(), 'tag' => array());

    /** What this request did */
    protected $result   = array();

    protected function addonId()
    {
        $addonId    = (int) $this -> getState('migrate.addon_id');

        return $addonId ?: Factory::getApplication() -> getInput() -> getInt('addon_id');
    }

    /**
     * The number of Joomla articles still to migrate.
     *
     * @return  integer
     */
    public function getTotal(array $filters = array())
    {
        return JcontentHelper::total($this -> getDatabase(), $this -> addonId(), JcontentHelper::filters($filters));
    }

    /**
     * The categories of Joomla Content, as options with their level.
     *
     * @return  object[]  id, title, level
     */
    public function getJoomlaCategories()
    {
        $db         = $this -> getDatabase();
        $extension  = JcontentHelper::COMPONENT;
        $query      = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'title', 'level')))
            -> from($db -> quoteName('#__categories'))
            -> where($db -> quoteName('extension') . ' = :extension')
            -> where($db -> quoteName('published') . ' <> -2')
            -> order($db -> quoteName('lft') . ' ASC')
            -> bind(':extension', $extension);

        return (array) $db -> setQuery($query) -> loadObjectList();
    }

    /**
     * The categories of TZ Portfolio, as options with their level.
     *
     * @return  object[]  id, title, level
     */
    public function getCategories()
    {
        $db     = $this -> getDatabase();
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'title', 'level')))
            -> from($db -> quoteName('#__tz_portfolio_categories'))
            -> where($db -> quoteName('parent_id') . ' > 0')
            -> where($db -> quoteName('published') . ' <> -2')
            -> order($db -> quoteName('lft') . ' ASC');

        return (array) $db -> setQuery($query) -> loadObjectList();
    }

    /**
     * The authors of the Joomla articles.
     *
     * @return  object[]  id, name
     */
    public function getAuthors()
    {
        $db     = $this -> getDatabase();
        $query  = $db -> getQuery(true)
            -> select('DISTINCT u.id, u.name')
            -> from($db -> quoteName('#__content', 'c'))
            -> join('INNER', $db -> quoteName('#__users', 'u') . ' ON u.id = c.created_by')
            -> order('u.name ASC');

        return (array) $db -> setQuery($query) -> loadObjectList();
    }

    /**
     * Migrates the next batch of articles.
     *
     * @param   array  $filters  From JcontentHelper::filters()
     *
     * @return  array  messages, articles, categories, tags, failed (Joomla ids), remaining, more
     */
    public function migrate(array $filters)
    {
        $db         = $this -> getDatabase();
        $addonId    = $this -> addonId();

        $this -> result = array('messages' => array(), 'articles' => 0, 'categories' => 0, 'tags' => 0,
            'failed' => array(), 'remaining' => 0, 'more' => false);

        if(!$addonId){
            throw new \RuntimeException(Text::_('JERROR_AN_ERROR_HAS_OCCURRED'));
        }

        if($filters['target'] && !$this -> categoryExists($filters['target'])){
            throw new \RuntimeException(Text::_('PLG_MIGRATION_JCONTENT_ERROR_TARGET_CATEGORY'));
        }

        $items  = JcontentHelper::items($db, $addonId, $filters);

        if(!$items){
            $this -> result['messages'][]   = Text::_('PLG_MIGRATION_JCONTENT_NO_ITEM');

            return $this -> result;
        }

        foreach($items as $item){
            try{
                $id = $this -> article($item, $filters['target']);

                $this -> result['articles']++;
                $this -> result['messages'][]   = Text::sprintf('PLG_MIGRATION_JCONTENT_ARTICLE_MIGRATED', (int) $item -> id, $id);
            }catch(\Throwable $e){
                $this -> result['failed'][]     = (int) $item -> id;
                $this -> result['messages'][]   = Text::sprintf('PLG_MIGRATION_JCONTENT_ARTICLE_FAILED', (int) $item -> id, $e -> getMessage());
            }
        }

        // What failed is left out of the count, so the migration ends
        $filters['skip']    = array_merge($filters['skip'], $this -> result['failed']);

        $this -> result['remaining']    = JcontentHelper::total($db, $addonId, $filters);
        $this -> result['more']         = $this -> result['remaining'] > 0;

        $this -> cleanCache(self::EXTENSION);

        return $this -> result;
    }

    /**
     * Saves one Joomla article as an article of TZ Portfolio.
     *
     * @return  integer  The id of the new article
     */
    protected function article($item, $target)
    {
        $db         = $this -> getDatabase();
        $categoryId = (int) $target ?: $this -> category((int) $item -> catid);

        if(!$categoryId){
            throw new \RuntimeException(Text::sprintf('PLG_MIGRATION_JCONTENT_ERROR_CATEGORY', (int) $item -> catid));
        }

        $table  = new ArticleTable($db);
        $data   = JcontentHelper::article($item, array_keys($table -> getFields()));

        if(!$table -> bind($data + array('catid' => $categoryId)) || !$table -> check()){
            throw new \RuntimeException((string) $table -> getError());
        }

        // check() has made the alias safe for a URL
        $table -> alias = JcontentHelper::alias($db, $table -> alias, $categoryId);

        if(!$table -> store()){
            throw new \RuntimeException((string) $table -> getError());
        }

        $id = (int) $table -> id;

        // The tables of Joomla lock and so end a transaction: what is half saved is taken out by hand
        try{
            $map    = (object) array('contentid' => $id, 'catid' => $categoryId, 'main' => 1);

            $db -> insertObject('#__tz_portfolio_content_category_map', $map);

            if((int) $table -> featured === 1){
                $featured   = (object) array('content_id' => $id, 'ordering' => 0);

                $db -> insertObject('#__tz_portfolio_content_featured_map', $featured);
            }

            foreach(JcontentHelper::tags($db, (int) $item -> id) as $tag){
                if($tagId = $this -> tag($tag)){
                    $row    = (object) array('tagsid' => $tagId, 'contentid' => $id);

                    $db -> insertObject('#__tz_portfolio_tag_content_map', $row);
                }
            }

            JcontentHelper::log($db, $this -> addonId(), $id, (int) $item -> id, JcontentHelper::KEY_ARTICLE);
        }catch(\Throwable $e){
            $this -> discard($table);

            throw $e;
        }

        return $id;
    }

    /**
     * Removes an article that could not be saved completely.
     */
    protected function discard(ArticleTable $table)
    {
        $db = $this -> getDatabase();
        $id = (int) $table -> id;

        if(!$id){
            return;
        }

        try{
            foreach(array('#__tz_portfolio_content_category_map' => 'contentid', '#__tz_portfolio_tag_content_map' => 'contentid',
                        '#__tz_portfolio_content_featured_map' => 'content_id') as $name => $column){
                $query  = $db -> getQuery(true)
                    -> delete($db -> quoteName($name))
                    -> where($db -> quoteName($column) . ' = ' . $id);

                $db -> setQuery($query) -> execute();
            }

            JcontentHelper::forget($db, JcontentHelper::KEY_ARTICLE, $id);

            $table -> delete($id);
        }catch(\Throwable $e){
            // The first error is the one to report
        }
    }

    protected function categoryExists($id)
    {
        $db     = $this -> getDatabase();
        $id     = (int) $id;
        $query  = $db -> getQuery(true)
            -> select('COUNT(*)')
            -> from($db -> quoteName('#__tz_portfolio_categories'))
            -> where($db -> quoteName('id') . ' = :id')
            -> where($db -> quoteName('parent_id') . ' > 0')
            -> bind(':id', $id, ParameterType::INTEGER);

        return (bool) $db -> setQuery($query) -> loadResult();
    }

    /**
     * The category of TZ Portfolio for a Joomla category: the one migrated before, one with the same
     * title or alias, or a new one.
     *
     * @return  integer  0 when the Joomla category does not exist
     */
    protected function category($joomlaId)
    {
        if(isset($this -> found['category'][$joomlaId])){
            return $this -> found['category'][$joomlaId];
        }

        $db     = $this -> getDatabase();
        $id     = JcontentHelper::logged($db, $this -> addonId(), JcontentHelper::KEY_CATEGORY, $joomlaId);

        if($id && $this -> categoryExists($id)){
            return $this -> found['category'][$joomlaId] = $id;
        }

        $extension  = JcontentHelper::COMPONENT;
        $query      = $db -> getQuery(true)
            -> select('*')
            -> from($db -> quoteName('#__categories'))
            -> where($db -> quoteName('id') . ' = :id')
            -> where($db -> quoteName('extension') . ' = :extension')
            -> bind(':id', $joomlaId, ParameterType::INTEGER)
            -> bind(':extension', $extension);
        $source     = $db -> setQuery($query) -> loadObject();

        if(!$source){
            return 0;
        }

        $title  = mb_strtolower((string) $source -> title, 'UTF-8');
        $alias  = mb_strtolower((string) $source -> alias, 'UTF-8');
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName('id'))
            -> from($db -> quoteName('#__tz_portfolio_categories'))
            -> where($db -> quoteName('parent_id') . ' > 0')
            -> where('(LOWER(' . $db -> quoteName('title') . ') = :title OR LOWER(' . $db -> quoteName('alias') . ') = :alias)')
            -> order($db -> quoteName('id') . ' ASC')
            -> bind(':title', $title)
            -> bind(':alias', $alias);

        if($id = (int) $db -> setQuery($query, 0, 1) -> loadResult()){
            return $this -> found['category'][$joomlaId] = $id;
        }

        $table  = new CategoryTable($db);
        $rootId = (int) $table -> getRootId();

        if(!$rootId){
            throw new \RuntimeException(Text::_('PLG_MIGRATION_JCONTENT_ERROR_ROOT_CATEGORY'));
        }

        $table -> setLocation($rootId, 'last-child');

        $data   = array(
            'id'            => 0,
            'parent_id'     => $rootId,
            'extension'     => self::EXTENSION,
            'title'         => (string) $source -> title,
            'alias'         => (string) $source -> alias,
            'note'          => (string) ($source -> note ?? ''),
            'description'   => (string) ($source -> description ?? ''),
            'published'     => JcontentHelper::published($source -> published),
            'access'        => (int) $source -> access,
            'language'      => (string) $source -> language,
            'metadesc'      => (string) ($source -> metadesc ?? ''),
            'metakey'       => (string) ($source -> metakey ?? ''),
            'metadata'      => (string) ($source -> metadata ?? '{}'),
            'params'        => '{}',
        );

        if(!$table -> bind($data) || !$table -> check() || !$table -> store()){
            throw new \RuntimeException((string) $table -> getError());
        }

        $table -> rebuildPath($table -> id);

        $id = (int) $table -> id;

        JcontentHelper::log($db, $this -> addonId(), $id, $joomlaId, JcontentHelper::KEY_CATEGORY);

        $this -> result['categories']++;
        $this -> result['messages'][]   = Text::sprintf('PLG_MIGRATION_JCONTENT_CATEGORY_MIGRATED', $joomlaId, $id);

        return $this -> found['category'][$joomlaId] = $id;
    }

    /**
     * The tag of TZ Portfolio for a Joomla tag: the one migrated before, one with the same title or
     * alias, or a new one.
     *
     * @return  integer
     */
    protected function tag($source)
    {
        $joomlaId   = (int) $source -> id;

        if(isset($this -> found['tag'][$joomlaId])){
            return $this -> found['tag'][$joomlaId];
        }

        $db     = $this -> getDatabase();
        $table  = new TagTable($db);
        $id     = JcontentHelper::logged($db, $this -> addonId(), JcontentHelper::KEY_TAG, $joomlaId);

        if($id && $table -> load($id)){
            return $this -> found['tag'][$joomlaId] = $id;
        }

        $title  = mb_strtolower((string) $source -> title, 'UTF-8');
        $alias  = mb_strtolower((string) $source -> alias, 'UTF-8');
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName('id'))
            -> from($db -> quoteName('#__tz_portfolio_tags'))
            -> where('(LOWER(' . $db -> quoteName('title') . ') = :title OR LOWER(' . $db -> quoteName('alias') . ') = :alias)')
            -> order($db -> quoteName('id') . ' ASC')
            -> bind(':title', $title)
            -> bind(':alias', $alias);

        if($id = (int) $db -> setQuery($query, 0, 1) -> loadResult()){
            return $this -> found['tag'][$joomlaId] = $id;
        }

        $table  = new TagTable($db);
        $data   = array(
            'id'            => 0,
            'title'         => (string) $source -> title,
            'alias'         => (string) $source -> alias,
            'published'     => JcontentHelper::published($source -> published),
            'description'   => (string) ($source -> description ?? ''),
        );

        if(!$table -> bind($data) || !$table -> check() || !$table -> store()){
            throw new \RuntimeException((string) $table -> getError());
        }

        $id = (int) $table -> id;

        JcontentHelper::log($db, $this -> addonId(), $id, $joomlaId, JcontentHelper::KEY_TAG);

        $this -> result['tags']++;
        $this -> result['messages'][]   = Text::sprintf('PLG_MIGRATION_JCONTENT_TAGS_MIGRATED', $joomlaId, $id);

        return $this -> found['tag'][$joomlaId] = $id;
    }
}
