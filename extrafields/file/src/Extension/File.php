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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Extrafields\File\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;

/**
 * Extra field "File": a file from the media manager, as a download link.
 */
class File extends ExtraFieldCommon
{
    private const TYPES = 'pdf|docx?|xlsx?|pptx?|od[tspg]|rtf|txt|csv|epub|zip|rar|7z|jpe?g|png|gif|webp|avif|svg|mp3|m4a|ogg|wav|mp4|webm|mov|dwg|dxf|skp|ai|eps|psd|indd|glb|stl';

    /**
     * The stored or posted value as an array of clean texts.
     */
    public static function data($value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        }

        $value = is_array($value) ? $value : (array) $value;

        return [
            'file' => self::path($value['file'] ?? '', self::TYPES),
            'text' => is_scalar($value['text'] ?? null) ? trim(strip_tags((string) $value['text'])) : '',
        ];
    }

    public static function clean($value): string
    {
        $data = self::data($value);

        return $data['file'] !== '' ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    }

    /**
     * A file of the site chosen in the media manager, or an http(s) address. Joomla adds details after "#".
     */
    private static function path($value, string $types): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        $path  = explode('#', $value, 2)[0];

        if ($path === '' || str_contains($path, '..') || preg_match('/["\'<>`\\\\]/', $value)
            || (preg_match('/^([a-z][a-z0-9+.-]*):/i', $path, $m) && !in_array(strtolower($m[1]), ['http', 'https'], true))
            || !preg_match('/\.(?:' . $types . ')$/i', (string) parse_url($path, PHP_URL_PATH))) {
            return '';
        }

        return $value;
    }

    /**
     * The address of a file for a link.
     */
    public static function address(string $path): string
    {
        $path = explode('#', $path, 2)[0];

        if (preg_match('#^(?:https?:)?//#i', $path)) {
            return $path;
        }

        return Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim(rawurldecode($path), '/'))));
    }

    /**
     * The type and the size of the file, for example "PDF, 1.2 MB".
     */
    public static function details(string $path): string
    {
        $path = rawurldecode(explode('#', $path, 2)[0]);
        $type = strtoupper(pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));
        $file = JPATH_ROOT . '/' . ltrim($path, '/');

        if (preg_match('#^(?:https?:)?//#i', $path) || str_contains($path, '..') || !is_file($file)) {
            return $type;
        }

        return $type . ', ' . HTMLHelper::_('number.bytes', filesize($file));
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

        $form = new Form('com_tz_portfolio.extrafields.file.' . (int) $this->id, ['control' => $this->name]);
        $form->setDatabase(Factory::getContainer()->get(DatabaseInterface::class));
        $form->load('<form><field name="file" type="media" types="documents,images,audios,videos" preview="false" label="PLG_EXTRAFIELDS_FILE_FILE_LABEL"/>'
            . '<field name="text" type="text" label="PLG_EXTRAFIELDS_FILE_TEXT_LABEL" description="PLG_EXTRAFIELDS_FILE_TEXT_DESC"/></form>');
        $form->bind(self::data($fieldValue ?? $this->value));

        if ($this->isRequired()) {
            $form->setFieldAttribute('file', 'required', 'true');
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

    public function getSearchInput($defaultValue = '')
    {
        return '';
    }

    public function onSearch(&$query, &$where, $search, $forceModifyQuery = false)
    {
    }

    // For the keyword search and Smart Search: only the text of the link
    public function getSearchTexts($value): array
    {
        return array_filter([self::data($value)['text']]);
    }

    public function getSearchColumn(string $column): string
    {
        return "CONVERT(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID($column), $column, '{}'), '$.text')) USING utf8mb4)";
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
