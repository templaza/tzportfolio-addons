<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    DuongTVTemPlaza

# Copyright: Copyright (C) 2011-2024 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Pricing_content\Extension;

defined('_JEXEC') or die;

/**
 * Cleans the data of the price boxes, when saved and again when shown
 * (records made by older versions were saved without checks).
 */
final class SafeContent
{
    const STANDARD_FONTS    = array('Verdana', 'Georgia', 'Arial', 'Impact', 'Tahoma', 'Trebuchet MS', 'Arial Black',
        'Times New Roman', 'Palatino Linotype', 'Lucida Sans Unicode', 'MS Serif', 'Comic Sans MS', 'Courier New',
        'Lucida Console');
    const COLUMNS   = array(1, 2, 3, 4, 6);
    const PARTS     = array('title' => '.tz-pricing-content-title', 'meta' => '.tz-pricing-content-meta',
        'price' => '.tz-pricing-content-price', 'price_meta' => '.tz-pricing-content-price-meta');

    public static function text($value): string
    {
        return is_scalar($value) ? trim(strip_tags((string) $value)) : '';
    }

    public static function escape($value): string
    {
        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function classes($value): string
    {
        $classes = preg_split('/\s+/', self::text($value)) ?: array();

        return implode(' ', array_filter($classes, static fn($c) => (bool) preg_match('/^[a-zA-Z_][a-zA-Z0-9_-]{0,99}$/D', $c)));
    }

    public static function length($value): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        // A number alone is taken as pixels
        if (preg_match('/^-?\d{1,4}(?:\.\d{1,3})?$/D', $value)) {
            return $value == 0 ? '0' : $value . 'px';
        }

        return preg_match('/^-?(?:\d{1,4}(?:\.\d{1,3})?|\.\d{1,3})(?:px|rem|em|%|vh|vw)$/D', $value) ? $value : '';
    }

    public static function color($value): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return preg_match('/^(?:#[0-9a-f]{3,8}|(?:rgb|rgba|hsl|hsla)\([0-9.,%\s]+\)|transparent|inherit|currentColor)$/iD', $value) ? $value : '';
    }

    /**
     * The font of the font field (JSON).
     */
    public static function font($value): array
    {
        $font = self::json($value);
        $safe = array();
        $patterns = array(
            'fontFamily'        => '/^[a-zA-Z0-9 -]{1,80}$/D',
            'fontWeight'        => '/^(?:[1-9]00|normal|bold)$/D',
            'fontStyle'         => '/^(?:normal|italic|oblique)$/D',
            'textTransform'     => '/^(?:none|uppercase|lowercase|capitalize)$/D',
            'textDecoration'    => '/^(?:none|underline|line-through|overline)$/D',
        );

        foreach ($patterns as $key => $pattern) {
            if (isset($font[$key]) && is_scalar($font[$key]) && preg_match($pattern, (string) $font[$key])) {
                $safe[$key] = (string) $font[$key];
            }
        }

        foreach (array('fontSize', 'lineHeight', 'letterSpacing') as $key) {
            $v = is_scalar($font[$key] ?? null) ? trim((string) $font[$key]) : '';

            // The line height may be a plain factor
            if ($key === 'lineHeight' && preg_match('/^\d(?:\.\d{1,2})?$/D', $v)) {
                $safe[$key] = $v;
                continue;
            }

            $v = preg_match('/^-?(?:\d{1,4}(?:\.\d{1,3})?|\.\d{1,3})(?:px|rem|em|%)$/D', $v) ? $v : '';
            if ($v !== '') {
                $safe[$key] = $v;
            }
        }

        return $safe;
    }

    /**
     * The values of a margin or padding field (JSON): size => side => length.
     */
    public static function box($value): array
    {
        $box = self::json($value);
        $safe = array();

        foreach (array('md', 'sm', 'xs') as $size) {
            foreach (array('top', 'right', 'bottom', 'left') as $side) {
                $entry = $box[$size] ?? array();
                if (!is_array($entry)) {
                    continue;
                }
                $v = self::length($entry[$side] ?? '');
                if ($v !== '') {
                    $safe[$size][$side] = $v;
                }
            }
        }

        return $safe;
    }

    /**
     * A plain number (for values in pixels), or an empty string.
     */
    public static function number($value): string
    {
        return is_scalar($value) && preg_match('/^-?\d{1,4}(?:\.\d{1,3})?$/D', trim((string) $value)) ? trim((string) $value) : '';
    }

    public static function heading($value): string
    {
        $value = is_scalar($value) ? strtolower(trim((string) $value)) : '';

        return in_array($value, array('h1', 'h2', 'h3', 'h4', 'h5', 'h6'), true) ? $value : 'h3';
    }

    /**
     * The CSS declarations of a font (JSON of the font field).
     */
    public static function fontCss($value): string
    {
        $properties = array('fontFamily' => 'font-family', 'fontWeight' => 'font-weight', 'fontSize' => 'font-size',
            'lineHeight' => 'line-height', 'fontStyle' => 'font-style', 'textTransform' => 'text-transform',
            'textDecoration' => 'text-decoration', 'letterSpacing' => 'letter-spacing');
        $css = '';

        foreach (self::font($value) as $key => $v) {
            $css .= $properties[$key] . ':' . ($key === 'fontFamily' ? '"' . $v . '"' : $v) . ';';
        }

        return $css;
    }

    /**
     * The CSS rules of a box field (margin, padding, border width) for the three screen sizes.
     *
     * @param   string  $selector  The CSS selector
     * @param   mixed   $value     The JSON of the box field
     * @param   string  $property  The property, with {side} for the side: margin-{side}
     * @param   string  $extra     Declarations added to every rule made
     */
    public static function boxCss(string $selector, $value, string $property, string $extra = ''): string
    {
        $medias = array('md' => '', 'sm' => '@media (min-width:768px) and (max-width:991px)', 'xs' => '@media (max-width:767px)');
        $box = self::box($value);
        $css = '';

        foreach ($medias as $size => $media) {
            $rules = '';

            foreach ($box[$size] ?? array() as $side => $v) {
                $rules .= str_replace('{side}', $side, $property) . ':' . $v . ';';
            }

            if ($rules !== '') {
                $css .= ($media !== '' ? $media . '{' : '') . $selector . '{' . $rules . $extra . '}' . ($media !== '' ? '}' : '');
            }
        }

        return $css;
    }

    /**
     * The font families of some font values that are not installed on every computer (loaded from Google Fonts).
     */
    public static function webFonts(array $values): array
    {
        $fonts = array();

        foreach ($values as $value) {
            $family = self::font($value)['fontFamily'] ?? '';

            if ($family !== '' && !in_array($family, self::STANDARD_FONTS, true)) {
                $fonts[$family] = $family;
            }
        }

        return array_values($fonts);
    }

    private static function json($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_object($value)) {
            return json_decode(json_encode($value), true) ?: array();
        }

        $decoded = is_string($value) ? json_decode($value, true) : null;

        return is_array($decoded) ? $decoded : array();
    }
    /**
     * An element of the list allowed, or the default one.
     */
    /**
     * A link for the button: http(s), mailto, tel, a path or an anchor. Script links are dropped.
     */
    public static function url($value): string
    {
        $value = self::text($value);

        if ($value === '' || preg_match('/[\s<>"\'`]/', $value) || preg_match('/^(?:javascript|data|vbscript):/i', $value)) {
            return '';
        }

        // A scheme is allowed only when it is http, https, mailto or tel
        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $value, $m) && !in_array(strtolower($m[1]), array('http', 'https', 'mailto', 'tel'), true)) {
            return '';
        }

        return $value;
    }

    public static function element($value, array $allowed, string $default): string
    {
        $value = is_scalar($value) ? strtolower(trim((string) $value)) : '';

        return in_array($value, $allowed, true) ? $value : $default;
    }

    /**
     * The whole record of an article.
     */
    public static function data($value): array
    {
        if (is_string($value)) {
            $value = self::json($value);
        }

        $raw = is_object($value) ? get_object_vars($value) : (is_array($value) ? $value : array());
        $out = array('custom_class' => self::classes($raw['custom_class'] ?? ''));

        foreach (array('column_lg' => 2, 'column_md' => 2, 'column_sm' => 1, 'column' => 1) as $key => $default) {
            $columns = is_scalar($raw[$key] ?? null) ? (int) $raw[$key] : 0;
            $out[$key] = in_array($columns, self::COLUMNS, true) ? $columns : $default;
        }

        foreach (array_keys(self::PARTS) as $part) {
            $font = self::font($raw[$part . '_font'] ?? '');
            $out[$part . '_font'] = $font ? json_encode($font) : '';
            $out[$part . '_color'] = self::color($raw[$part . '_color'] ?? '');
            $out[$part . '_margin_top'] = self::number($raw[$part . '_margin_top'] ?? '');
            $out[$part . '_margin_bottom'] = self::number($raw[$part . '_margin_bottom'] ?? '');
        }

        $font = self::font($raw['description_font'] ?? '');
        $out['description_font'] = $font ? json_encode($font) : '';

        $box = self::box($raw['pricing_content_margin'] ?? '');
        $out['pricing_content_margin'] = $box ? json_encode($box) : '';

        $headings = array('h1', 'h2', 'h3', 'h4', 'h5', 'h6');
        $blocks = array_merge($headings, array('div', 'span'));

        $out['prices'] = array();
        $items = $raw['prices'] ?? array();
        $items = is_object($items) ? get_object_vars($items) : (is_array($items) ? $items : array());

        foreach ($items as $item) {
            if (!is_array($item) && !is_object($item)) {
                continue;
            }

            $item = (array) $item;
            $price = array(
                'price'                 => self::text($item['price'] ?? ''),
                'price_element'         => self::element($item['price_element'] ?? '', $blocks, 'h3'),
                'price_meta'            => self::text($item['price_meta'] ?? ''),
                'price_meta_element'    => self::element($item['price_meta_element'] ?? '', $blocks, 'div'),
                'title'                 => self::text($item['title'] ?? ''),
                'title_element'         => self::element($item['title_element'] ?? '', $headings, 'h3'),
                'meta_text'             => self::text($item['meta_text'] ?? ''),
                'meta_element'          => self::element($item['meta_element'] ?? '', $blocks, 'div'),
                'description'           => is_scalar($item['description'] ?? null)
                    ? trim(strip_tags(str_replace(array("\r\n", "\r"), "\n", (string) $item['description']))) : '',
                'featured'              => is_scalar($item['featured'] ?? null) && (int) $item['featured'] === 1 ? 1 : 0,
                'button_text'           => self::text($item['button_text'] ?? ''),
                'button_link'           => self::url($item['button_link'] ?? ''),
            );

            if ($price['price'] === '' && $price['price_meta'] === '' && $price['title'] === ''
                && $price['meta_text'] === '' && $price['description'] === '' && $price['button_text'] === '') {
                continue;
            }

            $out['prices']['prices' . count($out['prices'])] = $price;
        }

        return $out;
    }

    /**
     * The CSS of a record.
     *
     * @param   array   $data      The cleaned record
     * @param   string  $selector  The selector of the block
     */
    public static function css(array $data, string $selector): string
    {
        $css = '';

        foreach (self::PARTS as $part => $class) {
            $rules = self::fontCss($data[$part . '_font']);

            if ($data[$part . '_margin_top'] !== '') {
                $rules .= 'margin-top:' . $data[$part . '_margin_top'] . 'px;';
            }
            if ($data[$part . '_margin_bottom'] !== '') {
                $rules .= 'margin-bottom:' . $data[$part . '_margin_bottom'] . 'px;';
            }
            if ($data[$part . '_color'] !== '') {
                $rules .= 'color:' . $data[$part . '_color'] . ';';
            }
            if ($rules !== '') {
                $css .= $selector . ' ' . $class . '{' . $rules . '}';
            }
        }

        if ($description = self::fontCss($data['description_font'])) {
            $css .= $selector . ' .tz-pricing-content-description{' . $description . '}';
        }

        return $css . self::boxCss($selector, $data['pricing_content_margin'], 'margin-{side}');
    }
}
