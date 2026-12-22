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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Extrafields\Location\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Common\ExtraFieldCommon;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

/**
 * Extra field "Location": an address with coordinates, used by Project Map.
 */
class Location extends ExtraFieldCommon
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
        $lat   = $text('lat');
        $lng   = $text('lng');
        $valid = is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180;

        return [
            'address' => $text('address'),
            'lat'     => $valid ? (string) round((float) $lat, 6) : '',
            'lng'     => $valid ? (string) round((float) $lng, 6) : '',
        ];
    }

    public static function clean($value): string
    {
        $data = self::data($value);

        return $data['address'] !== '' ? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
    }

    /**
     * The address of the place on a map site, or an empty text.
     */
    public function mapUrl(): string
    {
        $data = self::data($this->value);
        $spot = $data['lat'] !== '' ? $data['lat'] . ',' . $data['lng'] : $data['address'];

        if ($spot === '') {
            return '';
        }

        switch ($this->params->get('location_link', 'osm')) {
            case 'google':
                return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($spot);
            case 'osm':
                return $data['lat'] !== ''
                    ? 'https://www.openstreetmap.org/?mlat=' . $data['lat'] . '&mlon=' . $data['lng'] . '#map=15/' . $data['lat'] . '/' . $data['lng']
                    : 'https://www.openstreetmap.org/search?query=' . rawurlencode($spot);
        }

        return '';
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

        $form = new Form('com_tz_portfolio.extrafields.location.' . (int) $this->id, ['control' => $this->name]);
        $form->setDatabase(Factory::getContainer()->get(DatabaseInterface::class));
        $form->load('<form><field name="address" type="text" label="PLG_EXTRAFIELDS_LOCATION_ADDRESS_LABEL"/>'
            . '<field name="lat" type="text" inputmode="decimal" label="PLG_EXTRAFIELDS_LOCATION_LAT_LABEL"/>'
            . '<field name="lng" type="text" inputmode="decimal" label="PLG_EXTRAFIELDS_LOCATION_LNG_LABEL"/></form>');
        $form->bind(self::data($fieldValue ?? $this->value));

        if ($this->isRequired()) {
            $form->setFieldAttribute('address', 'required', 'true');
        }

        $html = '';

        foreach ($form->getFieldset() as $field) {
            if ($this->getAttribute('disabled', '', 'input')) {
                $form->setFieldAttribute($field->fieldname, 'disabled', 'true');
            }

            $html .= $form->renderField($field->fieldname);
        }

        if ($this->getAttribute('disabled', '', 'input')) {
            return $html;
        }

        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();

        if (!$wa->assetExists('script', 'tzportfolio.extrafields.location')) {
            $wa->registerScript('tzportfolio.extrafields.location', TZ_PortfolioUri::root() . '/add-ons/extrafields/location/js/location.js',
                ['version' => 'auto'], ['defer' => true]);
        }

        $wa->useScript('tzportfolio.extrafields.location');

        return '<div data-tz-location data-none="' . self::escape(Text::_('PLG_EXTRAFIELDS_LOCATION_FIND_NONE')) . '" data-error="' . self::escape(Text::_('PLG_EXTRAFIELDS_LOCATION_FIND_ERROR')) . '">' . $html
            . '<button type="button" class="btn btn-secondary">' . self::escape(Text::_('PLG_EXTRAFIELDS_LOCATION_FIND')) . '</button>'
            . ' <span role="status"></span><div class="form-text">' . self::escape(Text::_('PLG_EXTRAFIELDS_LOCATION_FIND_DESC')) . '</div></div>';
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

        // Part of the address
        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $where[] = $this->getSearchColumn($this->fieldvalue_column) . ' LIKE ' . $db->quote('%' . $db->escape($search, true) . '%', false);
    }

    // For the keyword search and Smart Search
    public function getSearchTexts($value): array
    {
        return array_filter([self::data($value)['address']]);
    }

    public function getSearchColumn(string $column): string
    {
        return "CONVERT(JSON_UNQUOTE(JSON_EXTRACT(IF(JSON_VALID($column), $column, '{}'), '$.address')) USING utf8mb4)";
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
