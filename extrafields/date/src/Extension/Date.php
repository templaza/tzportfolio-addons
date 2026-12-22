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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Extrafields\Date\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;

/**
 * Extra field "Date": a day, shown in the format of the site.
 */
class Date extends ExtraFieldCommon
{
    /**
     * A day as YYYY-MM-DD, or an empty text.
     */
    public static function clean($value): string
    {
        $value = is_scalar($value) ? substr(trim((string) $value), 0, 10) : '';

        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : '';
    }

    /**
     * The day in the format of the field.
     */
    public function format($value): string
    {
        $value = self::clean($value);

        if ($value === '') {
            return '';
        }

        $format = (string) $this->params->get('date_format', 'DATE_FORMAT_LC3');

        if ($format === 'custom') {
            $format = trim((string) $this->params->get('date_custom', '')) ?: 'DATE_FORMAT_LC3';
        }

        // A day has no time zone
        return HTMLHelper::_('date', $value, Text::_($format), 'UTC');
    }

    public function getInput($fieldValue = null, $group = null)
    {
        if (!$this->isPublished()) {
            return '';
        }

        // Sets "disabled" for a user who may not edit the value
        $this->getFieldValues();

        $this->setAttribute('type', 'date', 'input');
        $this->setAttribute('class', trim('form-control ' . $this->getInputClass()), 'input');
        $this->setAttribute('value', self::escape(self::clean($fieldValue ?? $this->value)), 'input');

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

        return $from !== '' && $to !== '' && $from > $to ? [$to, $from] : [$from, $to];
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

        $db = Factory::getContainer()->get(DatabaseInterface::class);

        if ($from !== '') {
            $where[] = $this->fieldvalue_column . ' >= ' . $db->quote($from);
        }

        if ($to !== '') {
            $where[] = '(' . $this->fieldvalue_column . ' <= ' . $db->quote($to) . ' AND ' . $this->fieldvalue_column . " <> '')";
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
