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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Button\Extension;

defined('_JEXEC') or die;

/**
 * Cleans the data of the buttons, when saved and again when shown
 * (records made by older versions were saved without checks).
 */
final class SafeContent
{
    const ALIGNMENTS    = array('', 'justify-content-start', 'justify-content-center', 'justify-content-end');
    const STANDARD_FONTS    = array('Verdana', 'Georgia', 'Arial', 'Impact', 'Tahoma', 'Trebuchet MS', 'Arial Black',
        'Times New Roman', 'Palatino Linotype', 'Lucida Sans Unicode', 'MS Serif', 'Comic Sans MS', 'Courier New',
        'Lucida Console');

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
     * The address of a button: http, https, mailto, tel, an address of this site or an anchor.
     */
    public static function url($value): string
    {
        $value = is_scalar($value) ? trim(html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8')) : '';

        if ($value === '' || preg_match('/[\x00-\x20<>"\'`\\\\]/', $value)) {
            return '';
        }

        if (preg_match('#^([a-z][a-z0-9+.\-]*):#i', $value, $match)) {
            return in_array(strtolower($match[1]), array('http', 'https', 'mailto', 'tel'), true) ? $value : '';
        }

        // No protocol-relative address and no encoded colon before the first slash
        if (strpos($value, '//') === 0 || preg_match('#^[^/?\#]*(?:%3a|&\#)#i', $value)) {
            return '';
        }

        return $value;
    }

    /**
     * The extra attributes of a link. Only harmless attributes are kept: no event handler, no style, no address.
     *
     * @return  array  name => value
     */
    public static function attributes($value): array
    {
        $value = is_scalar($value) ? (string) $value : '';
        $attributes = array();

        if (!preg_match_all('/([a-zA-Z][a-zA-Z0-9_:.-]*)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'<>=`]+)))?/', $value, $matches, PREG_SET_ORDER)) {
            return $attributes;
        }

        foreach ($matches as $match) {
            $name = strtolower($match[1]);

            if (!in_array($name, array('target', 'rel', 'title', 'download', 'id', 'role', 'hreflang', 'tabindex'), true)
                && !preg_match('/^(?:aria|data)-[a-z0-9-]{1,60}$/D', $name)) {
                continue;
            }

            $text = $match[2] ?? '';
            $text = $text !== '' ? $text : ($match[3] ?? '');
            $text = $text !== '' ? $text : ($match[4] ?? '');
            $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');

            if ($name === 'target' && !in_array($text, array('_blank', '_self', '_parent', '_top'), true)) {
                continue;
            }
            if ($name === 'id' && !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,99}$/D', $text)) {
                continue;
            }

            $attributes[$name] = $text;
        }

        // A link opened in a new window must not get access to this window
        if (($attributes['target'] ?? '') === '_blank') {
            $rel = preg_split('/\s+/', strtolower($attributes['rel'] ?? ''), -1, PREG_SPLIT_NO_EMPTY);
            $attributes['rel'] = implode(' ', array_unique(array_merge($rel, array('noopener'))));
        }

        return $attributes;
    }

    /**
     * The attributes as text, the way they are typed in the form.
     */
    public static function attributesText(array $attributes): string
    {
        $text = array();

        foreach ($attributes as $name => $value) {
            $text[] = $name . '="' . self::escape($value) . '"';
        }

        return implode(' ', $text);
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
     * The whole record of an article.
     */
    public static function data($value): array
    {
        if (is_string($value)) {
            $value = self::json($value);
        }

        $raw = is_object($value) ? get_object_vars($value) : (is_array($value) ? $value : array());
        $out = array(
            'alignment'     => self::text($raw['alignment'] ?? ''),
            'custom_class'  => self::classes($raw['custom_class'] ?? ''),
            'button_items'  => array(),
        );

        if (!in_array($out['alignment'], self::ALIGNMENTS, true)) {
            $out['alignment'] = '';
        }

        $items = $raw['button_items'] ?? array();
        $items = is_object($items) ? get_object_vars($items) : (is_array($items) ? $items : array());

        foreach ($items as $item) {
            if (!is_array($item) && !is_object($item)) {
                continue;
            }

            $item = (array) $item;
            $text = self::text($item['button_text'] ?? '');

            if ($text === '') {
                continue;
            }

            $font = self::font($item['button_font'] ?? '');
            $padding = self::box($item['button_padding'] ?? '');
            $margin = self::box($item['button_margin'] ?? '');

            $out['button_items']['button_items' . count($out['button_items'])] = array(
                'button_text'               => $text,
                'button_url'                => self::url($item['button_url'] ?? ''),
                'button_font'               => $font ? json_encode($font) : '',
                'button_color'              => self::color($item['button_color'] ?? ''),
                'button_color_hover'        => self::color($item['button_color_hover'] ?? ''),
                'button_background'         => self::color($item['button_background'] ?? ''),
                'button_background_hover'   => self::color($item['button_background_hover'] ?? ''),
                'button_border_radius'      => self::length($item['button_border_radius'] ?? ''),
                'button_padding'            => $padding ? json_encode($padding) : '',
                'button_margin'             => $margin ? json_encode($margin) : '',
                'button_class'              => self::classes($item['button_class'] ?? ''),
                'extra_attr'                => self::attributesText(self::attributes($item['extra_attr'] ?? '')),
            );
        }

        return $out;
    }

    /**
     * The CSS of the buttons of a record.
     *
     * @param   array   $data      The cleaned record
     * @param   string  $selector  The selector of the block
     *
     * @return  string
     */
    public static function css(array $data, string $selector): string
    {
        $css = '';
        $index = 0;
        $fontProperties = array('fontFamily' => 'font-family', 'fontWeight' => 'font-weight', 'fontSize' => 'font-size',
            'lineHeight' => 'line-height', 'fontStyle' => 'font-style', 'textTransform' => 'text-transform',
            'textDecoration' => 'text-decoration', 'letterSpacing' => 'letter-spacing');
        $medias = array('md' => '', 'sm' => '@media (min-width:768px) and (max-width:991px)', 'xs' => '@media (max-width:767px)');

        foreach ($data['button_items'] as $item) {
            $button = $selector . '-' . $index++ . ' .tz-btn';
            $rules = '';

            if ($item['button_color'] !== '') {
                $rules .= 'color:' . $item['button_color'] . ';';
            }
            if ($item['button_background'] !== '') {
                $rules .= 'background-color:' . $item['button_background'] . ';';
            }
            if ($item['button_border_radius'] !== '') {
                $rules .= 'border-radius:' . $item['button_border_radius'] . ';';
            }

            foreach (self::font($item['button_font']) as $key => $v) {
                $rules .= $fontProperties[$key] . ':' . ($key === 'fontFamily' ? '"' . $v . '"' : $v) . ';';
            }

            $hover = '';
            if ($item['button_color_hover'] !== '') {
                $hover .= 'color:' . $item['button_color_hover'] . ';';
            }
            if ($item['button_background_hover'] !== '') {
                $hover .= 'background-color:' . $item['button_background_hover'] . ';';
            }
            if ($hover !== '') {
                $rules .= 'transition:color .3s,background-color .3s;';
            }

            $boxes = array('padding' => self::box($item['button_padding']), 'margin' => self::box($item['button_margin']));

            foreach ($medias as $size => $media) {
                $sized = $size === 'md' ? $rules : '';

                foreach ($boxes as $property => $box) {
                    foreach ($box[$size] ?? array() as $side => $v) {
                        $sized .= $property . '-' . $side . ':' . $v . ';';
                    }
                }

                if ($sized !== '') {
                    $css .= ($media !== '' ? $media . '{' : '') . $button . '{' . $sized . '}' . ($media !== '' ? '}' : '');
                }
            }

            if ($hover !== '') {
                $css .= $button . ':hover,' . $button . ':focus{' . $hover . '}';
            }
        }

        return $css;
    }

    /**
     * The font families of a record that are not installed on every computer (loaded from Google Fonts).
     */
    public static function webFonts(array $data): array
    {
        $fonts = array();

        foreach ($data['button_items'] as $item) {
            $family = self::font($item['button_font'])['fontFamily'] ?? '';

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
}
