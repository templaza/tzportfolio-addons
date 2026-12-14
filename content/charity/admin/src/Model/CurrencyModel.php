<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;

/**
 * A currency of the Currency Manager.
 */
class CurrencyModel extends AddOnModel
{
    public $typeAlias = 'com_tz_portfolio.content.charity.currency';

    protected $plugin_type  = 'content';
    protected $addon_name   = 'charity';

    /**
     * Runs after the data manager stored the currency: only one currency can be the default one.
     */
    public function save($data)
    {
        $id = (int) ($data['id'] ?? 0);

        if(!$id || empty($data['default'])){
            return true;
        }

        $db     = $this -> getDatabase();
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName('extension_id'))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('id') . ' = :id')
            -> bind(':id', $id, ParameterType::INTEGER);
        $addonId    = (int) $db -> setQuery($query) -> loadResult();

        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'value')))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = ' . $db -> quote('currency'))
            -> where($db -> quoteName('id') . ' != :id')
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':id', $id, ParameterType::INTEGER);

        foreach((array) $db -> setQuery($query) -> loadObjectList() as $row){
            $value  = json_decode((string) $row -> value);

            if(!is_object($value) || empty($value -> default)){
                continue;
            }

            $value -> default   = '0';
            $json   = json_encode($value);
            $rowId  = (int) $row -> id;
            $update = $db -> getQuery(true)
                -> update($db -> quoteName('#__tz_portfolio_addon_data'))
                -> set($db -> quoteName('value') . ' = :value')
                -> where($db -> quoteName('id') . ' = :id')
                -> bind(':value', $json)
                -> bind(':id', $rowId, ParameterType::INTEGER);
            $db -> setQuery($update) -> execute();
        }

        return true;
    }
}
