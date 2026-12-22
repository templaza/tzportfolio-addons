<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: https://tzportfolio.com

# Technical Support:  https://github.com/templaza/tzportfolio-addons/issues

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Extrafields\Number\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;

/**
 * Extra field "Number": a number with a unit, searched by a range.
 */
class Number extends ExtraFieldCommon
{
    /**
     * A plain number such as 1250.5, or an empty text.
     */
    public static function clean($value): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        if (!preg_match('/^-?(?:\d{1,15}(?:\.\d{1,6})?|\.\d{1,6})$/D', $value)) {
            return '';
        }

        return rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');
    }

    private function decimals(string $value): int
    {
        $decimals = $this->params->get('number_decimals', '');

        return is_numeric($decimals) ? max(0, min(6, (int) $decimals)) : strlen(explode('.', $value)[1] ?? '');
    }

    /**
     * The number in the format of the language, with its unit.
     */
    public function format($value): string
    {
        $value = self::clean($value);

        if ($value === '') {
            return '';
        }

        $group = (int) $this->params->get('number_group', 1) ? Text::_('THOUSANDS_SEPARATOR') : '';

        return $this->params->get('number_prefix', '')
            . number_format((float) $value, $this->decimals($value), Text::_('DECIMALS_SEPARATOR'), $group)
            . $this->params->get('number_suffix', '');
    }

    public function getInput($fieldValue = null, $group = null)
    {
        if (!$this->isPublished()) {
            return '';
        }

        // Sets "disabled" for a user who may not edit the value
        $this->getFieldValues();

        $this->setAttribute('type', 'number', 'input');
        $this->setAttribute('class', trim('form-control ' . $this->getInputClass()), 'input');
        $this->setAttribute('value', self::escape(self::clean($fieldValue ?? $this->value)), 'input');
        $this->setAttribute('step', 'any', 'input');

        return '<input name="' . self::escape($this->name) . '" id="' . self::escape($this->getId()) . '"'
            . ($this->isRequired() ? ' required' : '') . $this->getAttribute(null, null, 'input') . '>';
    }

    public function getSearchName()
    {
        return 'fields[' . (int) $this->id . '][]';
    }

    /**
     * The lowest and highest value asked for.
     *
     * @return  array  Two cleaned values, each may be empty
     */
    public static function range($search): array
    {
        $search = is_array($search) ? array_values($search) : [$search, $search];
        $from   = self::clean($search[0] ?? '');
        $to     = self::clean($search[1] ?? '');

        return $from !== '' && $to !== '' && (float) $from > (float) $to ? [$to, $from] : [$from, $to];
    }

    public function getSearchInput($defaultValue = '')
    {
        if (!$this->isPublished()) {
            return '';
        }

        [$from, $to] = self::range($this->dataSearch[$this->id] ?? $defaultValue);

        $this->setVariable('from', $from);
        $this->setVariable('to', $to);

        return (string) $this->loadTmplFile('searchinput');
    }

    public function onSearch(&$query, &$where, $search, $forceModifyQuery = false)
    {
        [$from, $to] = self::range($search);

        if (!$this->isPublished() || ($from === '' && $to === '')) {
            return;
        }

        $id = (int) $this->id;

        $query->join('LEFT', '#__tz_portfolio_field_content_map AS field_values_' . $id . ' ON (c.id = field_values_' . $id
            . '.contentid AND field_values_' . $id . '.fieldsid = ' . $id . ')');

        // Only digits, a minus sign and a point reach the query
        $column = 'CAST(' . $this->fieldvalue_column . ' AS DECIMAL(24,6))';

        if ($from !== '') {
            $where[] = $column . ' >= ' . $from;
        }

        if ($to !== '') {
            $where[] = $column . ' <= ' . $to;
        }
    }

    // For the keyword search and Smart Search
    public function getSearchTexts($value): array
    {
        return array_filter([$this->format($value)]);
    }

    public static function escape($value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function getOutput($options = [])
    {
        return $this->isPublished() ? (string) $this->loadTmplFile('output') : '';
    }

    public function getListing($options = [])
    {
        return $this->getOutput($options);
    }

    protected function prepareFieldValue($value = '')
    {
        return self::clean($value);
    }
}
