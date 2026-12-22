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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Extrafields\Url\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;

/**
 * Extra field "URL": a link with its own text.
 */
class Url extends ExtraFieldCommon
{
    /**
     * The stored or posted value as an array of clean texts.
     */
    public static function data($value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        $value = is_array($value) ? $value : (array) $value;
        $text = static fn($key) => is_scalar($value[$key] ?? null) ? trim(strip_tags((string) $value[$key])) : '';
        $url   = $text('url');

        // http(s), mailto, tel or a path of this site
        if (preg_match('/[\s<>"\'`]/', $url)
            || (preg_match('/^([a-z][a-z0-9+.-]*):/i', $url, $m) && !in_array(strtolower($m[1]), ['http', 'https', 'mailto', 'tel'], true))) {
            $url = '';
        }

        // "example.com" without a scheme
        if (preg_match('#^(?:[a-z0-9-]+\.)+[a-z]{2,}(?:[/?\#].*)?$#i', $url) && !preg_match('#^[^/]+\.(?:html?|php)$#i', $url)) {
            $url = 'https://' . $url;
        }

        return ['url' => $url, 'text' => $text('text')];
    }

    public static function clean($value): string
    {
        $data = self::data($value);

        return $data['url'] !== '' ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    }

    /**
     * The inputs are Joomla form fields, posted as an array.
     */
    public function getInput($fieldValue = null, $group = null)
    {
        if (!$this->isPublished()) {
            return '';
        }

        // Sets "disabled" for a user who may not edit the value
        $this->getFieldValues();

        $form = new Form('com_tz_portfolio.extrafields.url.' . (int) $this->id, ['control' => $this->name]);
        $form->setDatabase(Factory::getContainer()->get(DatabaseInterface::class));
        $form->load('<form><field name="url" type="text" inputmode="url" hint="https://" label="PLG_EXTRAFIELDS_URL_URL_LABEL"/>'
            . '<field name="text" type="text" label="PLG_EXTRAFIELDS_URL_TEXT_LABEL" description="PLG_EXTRAFIELDS_URL_TEXT_DESC"/></form>');
        $form->bind(self::data($fieldValue ?? $this->value));

        if ($this->isRequired()) {
            $form->setFieldAttribute('url', 'required', 'true');
        }

        $html = '';

        foreach ($form->getFieldset() as $field) {
            if ($this->getAttribute('disabled', '', 'input')) {
                $form->setFieldAttribute($field->fieldname, 'disabled', 'true');
            }

            $html .= $form->renderField($field->fieldname);
        }

        return $html;
    }

    // There is no useful default value
    public function getInputDefault($group = null)
    {
        return '';
    }

    public function onSearch(&$query, &$where, $search, $forceModifyQuery = false)
    {
        $search = is_string($search) ? trim($search) : '';

        if (!$this->isPublished() || $search === '') {
            return;
        }

        $id = (int) $this->id;

        $query->join('LEFT', '#__tz_portfolio_field_content_map AS field_values_' . $id . ' ON (c.id = field_values_' . $id
            . '.contentid AND field_values_' . $id . '.fieldsid = ' . $id . ')');

        // Part of the address or the text
        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $where[] = $this->getSearchColumn($this->fieldvalue_column) . ' LIKE ' . $db->quote('%' . $db->escape($search, true) . '%', false);
    }

    // For the keyword search and Smart Search
    public function getSearchTexts($value): array
    {
        return array_values(array_filter(self::data($value)));
    }

    public function getSearchColumn(string $column): string
    {
        return "CONCAT_WS(' ', " . "CONVERT(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID($column), $column, '{}'), '$.url')) USING utf8mb4)"
            . ', ' . "CONVERT(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID($column), $column, '{}'), '$.text')) USING utf8mb4)" . ')';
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
