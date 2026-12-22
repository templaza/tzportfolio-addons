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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

/**
 * Cleans a testimonial, when saved and again when shown.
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
     * One testimonial.
     */
    public static function data($value): object
    {
        $raw    = self::record($value);
        $rating = $raw['rating'] ?? 0;
        $ids    = is_array($raw['articles'] ?? null) ? $raw['articles'] : [];
        $quote  = is_scalar($raw['quote'] ?? null) ? str_replace(["\r\n", "\r"], "\n", (string) $raw['quote']) : '';

        return (object) [
            'name'     => self::text($raw['name'] ?? ''),
            'role'     => self::text($raw['role'] ?? ''),
            'company'  => self::text($raw['company'] ?? ''),
            'link'     => self::url($raw['link'] ?? ''),
            'photo'    => self::image($raw['photo'] ?? ''),
            'quote'    => self::text($quote),
            'rating'   => is_numeric($rating) ? max(0, min(5, (int) $rating)) : 0,
            'featured' => !empty($raw['featured']) ? 1 : 0,
            'articles' => array_values(array_unique(array_filter(array_map(
                static fn($id) => is_scalar($id) ? (int) $id : 0,
                $ids
            ), static fn($id) => $id > 0))),
        ];
    }

    /**
     * The first letters of a name, for a testimonial without a photo.
     */
    public static function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = $words ? mb_substr($words[0], 0, 1) : '';
        $last  = count($words) > 1 ? mb_substr(end($words), 0, 1) : '';

        return mb_strtoupper($first . $last);
    }
}
