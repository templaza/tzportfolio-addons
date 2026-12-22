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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Before_after\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

/**
 * Cleans the pairs of images, when saved and again when shown.
 */
final class SafeContent
{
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
     * An image chosen in the media manager. Joomla adds its size after "#joomlaImage".
     */
    public static function image($value): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        $path  = explode('#', $value, 2)[0];

        if ($path === '' || str_contains($path, '..') || preg_match('/["\'<>`\\\\]/', $value)
            || (preg_match('/^([a-z][a-z0-9+.-]*):/i', $path, $m) && !in_array(strtolower($m[1]), ['http', 'https'], true))
            || !preg_match('/\.(?:jpe?g|png|gif|webp|avif)$/i', (string) parse_url($path, PHP_URL_PATH))) {
            return '';
        }

        return $value;
    }

    /**
     * The address and the size of an image.
     *
     * @return  array  src, width, height (0 when not known)
     */
    public static function imageData(string $value): array
    {
        $image = HTMLHelper::_('cleanImageURL', $value);
        $url   = (string) $image->url;

        if (!preg_match('#^(?:https?:)?//#i', $url)) {
            $url = Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', ltrim(rawurldecode($url), '/'))));
        }

        return [
            'src'    => $url,
            'width'  => (int) ($image->attributes['width'] ?? 0),
            'height' => (int) ($image->attributes['height'] ?? 0),
        ];
    }

    /**
     * The whole record of an article. A pair without one of its images is kept while the
     * article is edited, see complete().
     */
    public static function data($value): array
    {
        $raw = self::record($value);
        $out = ['pairs' => []];

        foreach (is_array($raw['pairs'] ?? null) ? $raw['pairs'] : [] as $pair) {
            if (!is_array($pair)) {
                continue;
            }

            $start = $pair['start'] ?? 50;
            $item  = [
                'before'       => self::image($pair['before'] ?? ''),
                'after'        => self::image($pair['after'] ?? ''),
                'caption'      => self::text($pair['caption'] ?? ''),
                'before_label' => self::text($pair['before_label'] ?? ''),
                'after_label'  => self::text($pair['after_label'] ?? ''),
                'start'        => is_numeric($start) ? max(0, min(100, (int) $start)) : 50,
            ];

            if ($item['before'] !== '' || $item['after'] !== '') {
                $out['pairs']['pairs' . count($out['pairs'])] = $item;
            }
        }

        return $out;
    }

    /**
     * The pairs that have both images.
     */
    public static function complete(array $data): array
    {
        return array_values(array_filter($data['pairs'], static fn($pair) => $pair['before'] !== '' && $pair['after'] !== ''));
    }
}
