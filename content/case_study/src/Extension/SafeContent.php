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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Case_study\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Filter\InputFilter;

/**
 * Cleans the data of a case study, when saved and again when shown.
 */
final class SafeContent
{
    public const STYLES = ['columns', 'steps', 'cards'];

    /** The facts of the project, in the order shown */
    public const FACTS  = ['client', 'industry', 'services', 'duration'];

    /** The parts of the story, in the order shown */
    public const PARTS  = ['challenge', 'solution', 'results'];

    private const MAX_METRICS = 4;

    public static function escape($value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function text($value): string
    {
        return is_scalar($value) ? trim(strip_tags((string) $value)) : '';
    }

    /**
     * The stored record or the posted form as an array.
     */
    private static function record($value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true);
        } elseif (is_object($value)) {
            $value = json_decode((string) json_encode($value), true);
        }

        return is_array($value) ? $value : [];
    }

    /**
     * A link: http(s), a path of the site or an anchor. Anything else is dropped.
     */
    public static function url($value): string
    {
        $value = self::text($value);

        if ($value === '' || preg_match('/[\s<>"\'`]/', $value)
            || (preg_match('/^([a-z][a-z0-9+.-]*):/i', $value, $m) && !in_array(strtolower($m[1]), ['http', 'https'], true))) {
            return '';
        }

        return $value;
    }

    /**
     * Text of the editor, without scripts, styles and event attributes.
     */
    public static function html($value): string
    {
        $filter = InputFilter::getInstance(
            ['p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'small', 'sub', 'sup', 'mark', 'blockquote',
                'code', 'ul', 'ol', 'li', 'a', 'img', 'h3', 'h4', 'h5', 'h6', 'hr'],
            ['href', 'src', 'alt', 'title', 'width', 'height', 'class', 'target', 'rel', 'loading'],
            0,
            0,
            1
        );
        $html   = trim((string) $filter->clean(is_scalar($value) ? (string) $value : '', 'html'));

        // An editor left empty still sends a paragraph
        return trim(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html, '<img>')))) === '' ? '' : $html;
    }

    /**
     * The whole record of an article.
     */
    public static function data($value): array
    {
        $raw = self::record($value);
        $out = [];

        foreach (self::FACTS as $key) {
            $out[$key] = self::text($raw[$key] ?? '');
        }

        foreach (self::PARTS as $key) {
            $out[$key] = self::html($raw[$key] ?? '');
        }

        $out['link']      = self::url($raw['link'] ?? '');
        $out['link_text'] = self::text($raw['link_text'] ?? '');
        $out['metrics']   = [];

        foreach (is_array($raw['metrics'] ?? null) ? $raw['metrics'] : [] as $metric) {
            $number = self::text($metric['value'] ?? '');

            if ($number !== '' && count($out['metrics']) < self::MAX_METRICS) {
                $out['metrics']['metrics' . count($out['metrics'])] = [
                    'value' => $number,
                    'label' => self::text($metric['label'] ?? ''),
                ];
            }
        }

        return $out;
    }

    /**
     * Whether a record has something to show.
     */
    public static function isEmpty(array $data): bool
    {
        return !array_filter($data);
    }
}
