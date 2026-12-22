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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Seo_schema\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Date\Date;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

/**
 * Builds the structured data (schema.org) of an article.
 */
class SchemaHelper
{
    public const TYPES = ['CreativeWork', 'VisualArtwork', 'Photograph', 'SoftwareApplication', 'Product', 'Article'];

    /** Image sizes, the largest first. Search engines ask for wide images */
    private const IMAGE_SIZES = ['_o', '_xl', '_l', '_m', ''];

    public static function text($value, int $limit = 0): string
    {
        $value = is_scalar($value) ? (string) $value : '';
        $value = html_entity_decode(strip_tags(str_replace('<', ' <', $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = trim((string) preg_replace('/\s+/u', ' ', $value));

        if ($limit && mb_strlen($value) > $limit) {
            $value = mb_substr($value, 0, $limit);
            $value = rtrim(mb_substr($value, 0, mb_strrpos($value, ' ') ?: $limit), ' ,.;:') . '…';
        }

        return $value;
    }

    public static function date($value): string
    {
        if (!is_string($value) || !preg_match('/^[1-9]\d{3}-/', $value)) {
            return '';
        }

        try {
            return (new Date($value))->toISO8601();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * An address with the domain of the site.
     */
    public static function absolute(string $url): string
    {
        if ($url === '' || preg_match('#^https?://#i', $url)) {
            return $url;
        }

        if (str_starts_with($url, '//')) {
            return Uri::getInstance()->getScheme() . ':' . $url;
        }

        return str_starts_with($url, '/')
            ? Uri::getInstance()->toString(['scheme', 'host', 'port']) . $url
            : Uri::root() . $url;
    }

    /**
     * The image of an article: the Image media type, or the first image of an Image Gallery.
     *
     * @return  array  An ImageObject, or an empty array
     */
    public static function image($media): array
    {
        if (is_string($media)) {
            $media = json_decode($media);
        }

        $url = $media->image->url_detail ?? '';
        $url = $url ?: ($media->image->url ?? '');

        if (!$url && isset($media->image_gallery->url)) {
            $urls = (array) $media->image_gallery->url;
            $url  = reset($urls);
        }

        if (!is_string($url) || $url === '') {
            return [];
        }

        $url  = ltrim((string) HTMLHelper::_('cleanImageURL', $url)->url, '/');

        // The Image media type has already turned the address into one below the folder of the site
        $base = ltrim(Uri::root(true), '/');

        if ($base !== '' && str_starts_with($url, $base . '/')) {
            $url = substr($url, strlen($base) + 1);
        }

        if (preg_match('#^https?://#i', $url)) {
            return ['@type' => 'ImageObject', 'url' => $url];
        }

        $dot  = strrpos($url, '.');
        $name = $dot === false ? $url : preg_replace('/_(?:xs|s|m|l|xl|o)$/', '', substr($url, 0, $dot));
        $ext  = $dot === false ? '' : substr($url, $dot);

        foreach (self::IMAGE_SIZES as $size) {
            $file = $name . $size . $ext;

            if (!str_contains($file, '..') && is_file(JPATH_ROOT . '/' . $file)) {
                $image = ['@type' => 'ImageObject', 'url' => Uri::root() . str_replace(' ', '%20', $file)];
                $info  = @getimagesize(JPATH_ROOT . '/' . $file);

                return $info ? $image + ['width' => $info[0], 'height' => $info[1]] : $image;
            }
        }

        return [];
    }

    /**
     * The article.
     *
     * @param   object  $article  The article
     * @param   array   $options  type, creator, url, description, language, price, currency
     */
    public static function article(object $article, array $options): array
    {
        $type   = $options['type'];
        $title  = self::text($article->title ?? '');
        $schema = [
            '@type'         => $type,
            '@id'           => $options['url'] . '#portfolio',
            'name'          => $title,
            'url'           => $options['url'],
            'description'   => self::text($options['description'] ?: ($article->introtext ?? ''), 300),
            'image'         => self::image($article->media ?? null),
        ];

        if ($type === 'Product') {
            $schema['brand']    = ['@id' => $options['creator']];
            $schema['category'] = self::text($article->category_title ?? '');

            // An offer needs a price and a currency
            if (is_numeric($options['price']) && $options['price'] >= 0 && preg_match('/^[A-Z]{3}$/', $options['currency'])) {
                $schema['offers'] = [
                    '@type'         => 'Offer',
                    'price'         => (string) $options['price'],
                    'priceCurrency' => $options['currency'],
                    'url'           => $options['url'],
                ];
            }

            return self::clean($schema);
        }

        $schema['headline']      = $type === 'Article' ? $title : '';
        $schema['author']        = $type === 'Article' ? ['@id' => $options['creator']] : '';
        $schema['creator']       = $type !== 'Article' ? ['@id' => $options['creator']] : '';
        $schema['dateCreated']   = self::date($article->created ?? '');
        $schema['datePublished'] = self::date($article->publish_up ?? '') ?: $schema['dateCreated'];
        $schema['dateModified']  = self::date($article->modified ?? '');
        $schema['genre']         = self::text($article->category_title ?? '');
        $schema['inLanguage']    = $options['language'];
        $schema['keywords']      = implode(', ', array_filter(array_map(
            static fn($tag) => self::text($tag->title ?? ''),
            is_array($article->listTags ?? null) ? $article->listTags : []
        )));

        return self::clean($schema);
    }

    /**
     * The breadcrumb of the page.
     *
     * @param   object[]  $items  name and link, from the first level to the page
     */
    public static function breadcrumb(array $items, string $url): array
    {
        $list = [];

        foreach ($items as $i => $item) {
            $list[] = self::clean([
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'name'     => self::text($item->name),
                'item'     => $i + 1 < count($items) ? self::absolute((string) $item->link) : '',
            ]);
        }

        return count($list) > 1 ? ['@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $list] : [];
    }

    /**
     * Drops empty values.
     */
    public static function clean(array $schema): array
    {
        return array_filter($schema, static fn($value) => $value !== '' && $value !== [] && $value !== null);
    }
}
