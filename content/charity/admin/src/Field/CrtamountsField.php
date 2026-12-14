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
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Charity\Administrator\Field;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\TextField;
use Joomla\Database\DatabaseInterface;

/**
 * The amounts a visitor can pick for a cause, separated by commas.
 * A new article starts with the amounts of the Amount Manager.
 */
class CrtamountsField extends TextField
{
    protected $type = 'Crtamounts';

    protected function getInput(){
        $amounts    = array();

        foreach(explode(',', (string) $this -> value) as $amount){
            if(is_numeric(trim($amount)) && (float) $amount > 0){
                $amounts[]  = (float) $amount + 0;
            }
        }

        if(!count($amounts) && trim((string) $this -> value) === ''){
            $amounts    = $this -> getDefaultAmounts();
        }

        $this -> value  = implode(',', $amounts);
        $this -> hint   = $this -> hint ?: '10,20,50,100';

        return parent::getInput();
    }

    protected function getDefaultAmounts(){
        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName('d.value'))
            -> from($db -> quoteName('#__tz_portfolio_addon_data', 'd'))
            -> join('INNER', $db -> quoteName('#__tz_portfolio_extensions', 'e') . ' ON ' . $db -> quoteName('e.id') . ' = ' . $db -> quoteName('d.extension_id'))
            -> where($db -> quoteName('e.element') . ' = ' . $db -> quote('charity'))
            -> where($db -> quoteName('e.folder') . ' = ' . $db -> quote('content'))
            -> where($db -> quoteName('d.element') . ' = ' . $db -> quote('amounts'))
            -> order($db -> quoteName('d.id') . ' ASC');

        $amounts    = array();
        try {
            foreach((array) $db -> setQuery($query) -> loadColumn() as $json){
                $value  = json_decode((string) $json);
                if(is_object($value) && (!isset($value -> published) || (int) $value -> published === 1)
                    && is_numeric($value -> price ?? null) && (float) $value -> price > 0){
                    $amounts[]  = (float) $value -> price + 0;
                }
            }
        } catch (\Exception $e) {
            return array();
        }

        return $amounts;
    }
}
