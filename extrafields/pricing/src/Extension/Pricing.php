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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Extrafields\Pricing\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

defined('_JEXEC') or die;

/**
 * Fields Pricing Add-On: a price with a currency symbol, searched by a range.
 */
class Pricing extends ExtraFieldCommon
{
    protected $multiple_option  = false;

    public function getInput($fieldValue = null, $group = null){
        if(!$this -> isPublished()){
            return '';
        }

        $classes    = trim($this -> getInputClass() . ' form-control');

        $this -> setAttribute('class', $classes, 'input');
        $this -> setAttribute('type', 'number', 'input');
        $this -> setAttribute('step', 'any', 'input');

        if($this -> params -> get('placeholder', '')){
            $this -> setAttribute('placeholder', htmlspecialchars((string) $this -> params -> get('placeholder', ''),
                ENT_COMPAT, 'UTF-8'), 'input');
        }

        $value  = !is_null($fieldValue) ? $fieldValue : $this -> value;
        $value  = self::number($value);

        $this -> setAttribute('value', $value === null ? '' : (string) $value, 'input');

        return parent::getInput($fieldValue, $group);
    }

    /**
     * A number from a stored or posted value, or null when the value is not a number.
     *
     * @return  float|null
     */
    public static function number($value){
        if(is_array($value)){
            $value  = reset($value);
        }

        $value  = is_scalar($value) ? trim((string) $value) : '';

        return preg_match('/^-?(?:\d{1,15}(?:\.\d{1,6})?|\.\d{1,6})$/D', $value) ? (float) $value : null;
    }

    /**
     * The number of digits after the decimal point.
     *
     * @return  integer  0 to 6
     */
    public function decimals(){
        // Without a decimal point there is nothing to show after it
        if((string) $this -> params -> get('decimal_point', '0') === '0'){
            return 0;
        }

        return max(0, min(6, (int) $this -> params -> get('decimal_digit', 2)));
    }

    /**
     * The decimal point and the thousands separator of the field.
     *
     * @return  string[]
     */
    public function separators(){
        $thousands  = array('space' => ' ', 'dot' => '.', 'comma' => ',');
        $decimal    = array('dot' => '.', 'comma' => ',');

        return array(
            $decimal[(string) $this -> params -> get('decimal_point', '0')] ?? '',
            $thousands[(string) $this -> params -> get('thousands_separator', 'comma')] ?? '',
        );
    }

    /**
     * A price as text: the number in the format of the field with the symbol before or after it.
     *
     * @param   mixed  $value  The number
     *
     * @return  string  Plain text (escape it for HTML), or an empty string when the value is not a number
     */
    public function format($value){
        $number = self::number($value);

        if($number === null){
            return '';
        }

        list($point, $thousands)    = $this -> separators();

        $text   = number_format($number, $this -> decimals(), $point, $thousands);
        $symbol = (string) $this -> params -> get('symbol_text', '');

        return $this -> params -> get('symbol_placement', 'before') == 'before' ? $symbol . $text : $text . $symbol;
    }

    /**
     * The numbers of a comma separated option, in rising order.
     *
     * @return  float[]
     */
    public function steps($option){
        $steps  = array();

        foreach(explode(',', (string) $option) as $step){
            $step   = self::number($step);

            if($step !== null){
                $steps[(string) $step]  = $step;
            }
        }

        sort($steps, SORT_NUMERIC);

        return $steps;
    }

    /**
     * The lowest and highest price of the range search.
     *
     * @return  float[]
     */
    public function bounds(){
        $min    = (float) (self::number($this -> params -> get('min_value', 0)) ?? 0);
        $max    = (float) (self::number($this -> params -> get('max_value', 0)) ?? 0);

        return $max < $min ? array($max, $min) : array($min, $max);
    }

    /**
     * The lowest and highest price asked for.
     *
     * @param   mixed  $search  The value of the request
     *
     * @return  array  Two values, each a number or null
     */
    public static function range($search){
        if(!is_array($search)){
            return array(null, null);
        }

        $values = array_values($search);
        $min    = self::number($values[0] ?? '');
        $max    = self::number($values[1] ?? '');

        if($min !== null && $max !== null && $min > $max){
            return array($max, $min);
        }

        return array($min, $max);
    }

    public function getSearchName(){
        return 'fields[' . $this -> id . '][]';
    }

    public function getSearchInput($defaultValue = ''){
        if(!$this -> isPublished()){
            return '';
        }

        if(isset($this -> dataSearch[$this -> id])){
            $defaultValue   = $this -> dataSearch[$this -> id];
        }else{
            $fields = Factory::getApplication() -> input -> get('fields', array(), 'array');

            if(isset($fields[$this -> id])){
                $defaultValue   = $fields[$this -> id];
            }
        }

        list($min, $max)    = self::range($defaultValue);

        $slider = (int) $this -> params -> get('tztype', 1) != 1;

        if($slider){
            list($low, $high)   = $this -> bounds();

            $min    = $min === null ? $low : max($low, min($high, $min));
            $max    = $max === null ? $high : max($low, min($high, $max));

            $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();
            $base   = TZ_PortfolioUri::root() . '/add-ons/extrafields/pricing';

            if(!$wa -> assetExists('style', 'tzportfolio.extrafields.pricing')){
                $wa -> registerStyle('tzportfolio.extrafields.pricing', $base . '/css/style.css', array('version' => 'auto'));
                $wa -> registerScript('tzportfolio.extrafields.pricing', $base . '/js/range.js', array('version' => 'auto'),
                    array('defer' => true));
            }

            $wa -> useStyle('tzportfolio.extrafields.pricing') -> useScript('tzportfolio.extrafields.pricing');

            $this -> setVariable('low', $low);
            $this -> setVariable('high', $high);
        }

        $this -> setVariable('slider', $slider);
        $this -> setVariable('value_min', $min);
        $this -> setVariable('value_max', $max);
        $this -> setVariable('options_min', $slider ? array() : $this -> steps($this -> params -> get('min_values', '')));
        $this -> setVariable('options_max', $slider ? array() : $this -> steps($this -> params -> get('max_values', '')));

        return (string) $this -> loadTmplFile('searchinput');
    }

    public function onSearch(&$query, &$where, $search, $forceModifyQuery = false){
        if(!$this -> isPublished()){
            return '';
        }

        list($min, $max)    = self::range($search);

        // The whole range of the slider is no filter
        if((int) $this -> params -> get('tztype', 1) != 1 && $min !== null && $max !== null){
            list($low, $high)   = $this -> bounds();

            if($min <= $low && $max >= $high){
                return '';
            }
        }

        if($min === null && $max === null){
            return '';
        }

        // Joined on every call, as the core does: each query that is built needs it
        $query -> join('LEFT', '#__tz_portfolio_field_content_map AS field_values_' . (int) $this -> id
            . ' ON (c.id = field_values_' . (int) $this -> id . '.contentid AND field_values_' . (int) $this -> id
            . '.fieldsid = ' . (int) $this -> id . ')');

        // Only digits, a minus sign and a point reach the query
        $sql    = static function($number){
            return number_format((float) $number, 6, '.', '');
        };
        $column = 'CAST(' . $this -> fieldvalue_column . ' AS DECIMAL(24,6))';

        if($min !== null && $max !== null){
            $where[]    = '(' . $column . ' BETWEEN ' . $sql($min) . ' AND ' . $sql($max) . ')';
        }elseif($min !== null){
            $where[]    = '(' . $column . ' >= ' . $sql($min) . ')';
        }else{
            $where[]    = '(' . $column . ' <= ' . $sql($max) . ')';
        }
    }
}
