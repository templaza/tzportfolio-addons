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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

/**
 * Cleans people and credits, when saved and again when shown.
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
     * The credits of an article.
     *
     * @return  array  credits: list of role, people (ids), names (text, separated with commas)
     */
    public static function data($value): array
    {
        $credits = [];

        foreach (self::record(self::record($value)['credits'] ?? []) as $row) {
            $row    = self::record($row);
            $credit = [
                'role'   => mb_substr(self::text($row['role'] ?? ''), 0, 160),
                'people' => self::ids($row['people'] ?? []),
                'names'  => implode(', ', self::names($row['names'] ?? '')),
            ];

            if ($credit['people'] || $credit['names'] !== '') {
                $credits[] = $credit;
            }
        }

        return ['credits' => $credits];
    }

    /**
     * One person of the data manager.
     */
    public static function person($value): object
    {
        $raw   = self::record($value);
        $bio   = is_scalar($raw['bio'] ?? null) ? str_replace(["\r\n", "\r"], "\n", (string) $raw['bio']) : '';
        $lines = is_scalar($raw['links'] ?? null) ? preg_split('/\s+/', (string) $raw['links'], -1, PREG_SPLIT_NO_EMPTY) : [];

        return (object) [
            'name'   => mb_substr(self::text($raw['name'] ?? ''), 0, 160),
            'job'    => mb_substr(self::text($raw['job'] ?? ''), 0, 160),
            'photo'  => self::image($raw['photo'] ?? ''),
            'bio'    => self::text($bio),
            'links'  => implode("\n", array_unique(array_filter(array_map([self::class, 'url'], $lines), static fn($url) => preg_match('#^https?://#i', $url)))),
            'listed' => !array_key_exists('listed', $raw) || !empty($raw['listed']) ? 1 : 0,
        ];
    }

    /**
     * @return  int[]
     */
    private static function ids($value): array
    {
        $ids = array_map(static fn($id) => is_scalar($id) ? (int) $id : 0, is_array($value) ? $value : self::record($value));

        return array_values(array_unique(array_filter($ids, static fn($id) => $id > 0)));
    }

    /**
     * @return  string[]
     */
    public static function names($value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', self::text($value))), 'strlen'));
    }

    /**
     * The name of the site a link goes to: "Instagram" for https://www.instagram.com/example
     */
    public static function linkName(string $url): string
    {
        $host  = preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
        $known = [
            'instagram.com' => 'Instagram', 'linkedin.com' => 'LinkedIn', 'behance.net' => 'Behance', 'dribbble.com' => 'Dribbble',
            'facebook.com' => 'Facebook', 'x.com' => 'X', 'twitter.com' => 'X', 'youtube.com' => 'YouTube', 'vimeo.com' => 'Vimeo',
            'github.com' => 'GitHub', 'pinterest.com' => 'Pinterest', 'imdb.com' => 'IMDb', 'tiktok.com' => 'TikTok',
        ];

        foreach ($known as $domain => $name) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return $name;
            }
        }

        return $host;
    }

    /**
     * The first letters of a name, for a person without a photo.
     */
    public static function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = $words ? mb_substr($words[0], 0, 1) : '';
        $last  = count($words) > 1 ? mb_substr(end($words), 0, 1) : '';

        return mb_strtoupper($first . $last);
    }
}
