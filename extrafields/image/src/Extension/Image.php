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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Extrafields\Image\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;

/**
 * Extra field "Image": an image from the media manager.
 */
class Image extends ExtraFieldCommon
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

        return [
            'image' => self::path($value['image'] ?? '', 'jpe?g|png|gif|webp|avif|svg'),
            'alt'   => is_scalar($value['alt'] ?? null) ? trim(strip_tags((string) $value['alt'])) : '',
        ];
    }

    public static function clean($value): string
    {
        $data = self::data($value);

        return $data['image'] !== '' ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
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
     * The inputs are Joomla form fields, posted as an array.
     */
    public function getInput($fieldValue = null, $group = null)
    {
        if (!$this->isPublished()) {
            return '';
        }

        // Sets "disabled" for a user who may not edit the value
        $this->getFieldValues();

        $form = new Form('com_tz_portfolio.extrafields.image.' . (int) $this->id, ['control' => $this->name]);
        $form->setDatabase(Factory::getContainer()->get(DatabaseInterface::class));
        $form->load('<form><field name="image" type="media" types="images" label="PLG_EXTRAFIELDS_IMAGE_IMAGE_LABEL"/>'
            . '<field name="alt" type="text" label="PLG_EXTRAFIELDS_IMAGE_ALT_LABEL" description="PLG_EXTRAFIELDS_IMAGE_ALT_DESC"/></form>');
        $form->bind(self::data($fieldValue ?? $this->value));

        if ($this->isRequired()) {
            $form->setFieldAttribute('image', 'required', 'true');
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

    // For the keyword search and Smart Search: there is no text to find
    public function getSearchTexts($value): array
    {
        return [];
    }

    public function getSearchColumn(string $column): string
    {
        return '';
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
