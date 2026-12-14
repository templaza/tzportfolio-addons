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
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Jcontent\Site\Helper\JcontentHelper;

/**
 * The history of the migration and its totals.
 */
class DashboardModel extends ListModel
{
    protected $context  = 'com_tz_portfolio.addon.migration.jcontent.dashboard';

    protected function populateState($ordering = 'm.id', $direction = 'desc')
    {
        $app    = Factory::getApplication();

        $this -> setState('dashboard.addon_id', $app -> getInput() -> getInt('addon_id'));

        $type   = (string) $app -> getUserStateFromRequest($this -> context . '.filter.type', 'filter_type', '', 'cmd');

        $this -> setState('filter.type', isset(JcontentHelper::keys()[$type]) ? $type : '');

        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this -> getState('dashboard.addon_id') . ':' . $this -> getState('filter.type'));
    }

    protected function getListQuery()
    {
        $db         = $this -> getDatabase();
        $addonId    = (int) $this -> getState('dashboard.addon_id');
        $keys       = JcontentHelper::keys();
        $type       = (string) $this -> getState('filter.type');
        $query      = $db -> getQuery(true)
            -> select($db -> quoteName(array('m.id', 'm.data_id', 'm.meta_id', 'm.meta_key')))
            -> from($db -> quoteName(JcontentHelper::META_TABLE, 'm'))
            -> where('m.addon_id = :addonid')
            -> whereIn('m.meta_key', isset($keys[$type]) ? array($keys[$type]) : array_values($keys), ParameterType::STRING)
            -> order('m.id DESC')
            -> bind(':addonid', $addonId, ParameterType::INTEGER);

        return $query;
    }

    /**
     * The lines of the history with the titles on both sides.
     *
     * @return  object[]  id, type, data_id, meta_id, title (TZ Portfolio), source (Joomla); a title is
     *                    null when the item no longer exists
     */
    public function getItems()
    {
        $items  = parent::getItems();

        if(!$items){
            return array();
        }

        $types  = array_flip(JcontentHelper::keys());
        $tables = array(
            'article'   => array('#__tz_portfolio_content', '#__content'),
            'category'  => array('#__tz_portfolio_categories', '#__categories'),
            'tag'       => array('#__tz_portfolio_tags', '#__tags'),
        );
        $ids    = array();

        foreach($items as $item){
            $item -> type   = $types[$item -> meta_key] ?? '';
            $item -> title  = null;
            $item -> source = null;

            if($item -> type !== ''){
                $ids[$item -> type][0][]    = (int) $item -> data_id;
                $ids[$item -> type][1][]    = (int) $item -> meta_id;
            }
        }

        $db     = $this -> getDatabase();
        $titles = array();

        foreach($ids as $type => $sides){
            foreach($sides as $side => $list){
                $query  = $db -> getQuery(true)
                    -> select($db -> quoteName(array('id', 'title')))
                    -> from($db -> quoteName($tables[$type][$side]))
                    -> whereIn($db -> quoteName('id'), array_values(array_unique($list)));

                $titles[$type][$side]   = $db -> setQuery($query) -> loadAssocList('id', 'title');
            }
        }

        foreach($items as $item){
            if($item -> type !== ''){
                $item -> title  = $titles[$item -> type][0][$item -> data_id] ?? null;
                $item -> source = $titles[$item -> type][1][$item -> meta_id] ?? null;
            }
        }

        return $items;
    }

    /**
     * How much Joomla has and how much is migrated.
     *
     * @return  array  For article, category and tag: total and migrated
     */
    public function getStatistics()
    {
        $db         = $this -> getDatabase();
        $addonId    = (int) $this -> getState('dashboard.addon_id');
        $extension  = JcontentHelper::COMPONENT;
        $typeAlias  = JcontentHelper::TYPE_ALIAS;
        $result     = array();

        $totals = array(
            'article'   => $db -> getQuery(true) -> select('COUNT(*)') -> from($db -> quoteName('#__content')),
            'category'  => $db -> getQuery(true) -> select('COUNT(*)') -> from($db -> quoteName('#__categories'))
                -> where($db -> quoteName('extension') . ' = :extension') -> bind(':extension', $extension),
            'tag'       => $db -> getQuery(true) -> select('COUNT(DISTINCT ' . $db -> quoteName('tag_id') . ')')
                -> from($db -> quoteName('#__contentitem_tag_map'))
                -> where($db -> quoteName('type_alias') . ' = :typealias') -> bind(':typealias', $typeAlias),
        );

        $query  = $db -> getQuery(true)
            -> select($db -> quoteName('meta_key') . ', COUNT(DISTINCT ' . $db -> quoteName('meta_id') . ') AS ' . $db -> quoteName('total'))
            -> from($db -> quoteName(JcontentHelper::META_TABLE))
            -> where($db -> quoteName('addon_id') . ' = :addonid')
            -> whereIn($db -> quoteName('meta_key'), array_values(JcontentHelper::keys()), ParameterType::STRING)
            -> group($db -> quoteName('meta_key'))
            -> bind(':addonid', $addonId, ParameterType::INTEGER);
        $done   = $db -> setQuery($query) -> loadAssocList('meta_key', 'total');

        foreach(JcontentHelper::keys() as $type => $key){
            $result[$type]  = array(
                'total'     => (int) $db -> setQuery($totals[$type]) -> loadResult(),
                'migrated'  => (int) ($done[$key] ?? 0),
            );
        }

        return $result;
    }
}
