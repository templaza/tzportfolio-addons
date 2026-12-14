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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leaderprice\Extension;

defined('_JEXEC') or die;

/**
 * Cleans the data of the price list, when saved and again when shown
 * (records made by older versions were saved without checks).
 */
final class SafeContent
{
    const STANDARD_FONTS    = array('Verdana', 'Georgia', 'Arial', 'Impact', 'Tahoma', 'Trebuchet MS', 'Arial Black',
        'Times New Roman', 'Palatino Linotype', 'Lucida Sans Unicode', 'MS Serif', 'Comic Sans MS', 'Courier New',
        'Lucida Console');
    const CARD_STYLES   = array('none', 'default', 'primary', 'secondary', 'custom');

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
     * The whole record of an article.
     */
    public static function data($value): array
    {
        if (is_string($value)) {
            $value = self::json($value);
        }

        $raw = is_object($value) ? get_object_vars($value) : (is_array($value) ? $value : array());
        $out = array(
            'title'                 => self::text($raw['title'] ?? ''),
            'title_element'         => self::heading($raw['title_element'] ?? ''),
            'title_color'           => self::color($raw['title_color'] ?? ''),
            'title_color_hover'     => self::color($raw['title_color_hover'] ?? ''),
            'title_margin_top'      => self::number($raw['title_margin_top'] ?? ''),
            'title_margin_bottom'   => self::number($raw['title_margin_bottom'] ?? ''),
            'custom_class'          => self::classes($raw['custom_class'] ?? ''),
        );
        $font = self::font($raw['title_font'] ?? '');
        $out['title_font'] = $font ? json_encode($font) : '';

        $out['card_style'] = self::text($raw['card_style'] ?? '');
        if (!in_array($out['card_style'], self::CARD_STYLES, true)) {
            $out['card_style'] = 'default';
        }

        foreach (array('card_color', 'card_background', 'border_color', 'leader_color', 'price_color') as $key) {
            $out[$key] = self::color($raw[$key] ?? '');
        }

        $out['border_radius'] = self::number($raw['border_radius'] ?? '');

        foreach (array('leader_font', 'price_font') as $key) {
            $font = self::font($raw[$key] ?? '');
            $out[$key] = $font ? json_encode($font) : '';
        }

        foreach (array('card_border_width', 'leaderprice_margin') as $key) {
            $box = self::box($raw[$key] ?? '');
            $out[$key] = $box ? json_encode($box) : '';
        }

        $out['leader_items'] = array();
        $items = $raw['leader_items'] ?? array();
        $items = is_object($items) ? get_object_vars($items) : (is_array($items) ? $items : array());

        foreach ($items as $item) {
            if (!is_array($item) && !is_object($item)) {
                continue;
            }

            $item = (array) $item;
            $title = self::text($item['title'] ?? '');
            $price = self::text($item['price'] ?? '');

            if ($title === '' && $price === '') {
                continue;
            }

            $out['leader_items']['leader_items' . count($out['leader_items'])] = array('title' => $title, 'price' => $price);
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
        $title = self::fontCss($data['title_font']);
        if ($data['title_margin_top'] !== '') {
            $title .= 'margin-top:' . $data['title_margin_top'] . 'px;';
        }
        if ($data['title_margin_bottom'] !== '') {
            $title .= 'margin-bottom:' . $data['title_margin_bottom'] . 'px;';
        }
        if ($data['title_color'] !== '') {
            $title .= 'color:' . $data['title_color'] . ';';
        }
        if ($data['title_color_hover'] !== '') {
            $title .= 'transition:color .3s;';
            $css .= $selector . ':hover .tz-leaderprice-title{color:' . $data['title_color_hover'] . ';}';
        }
        if ($title !== '') {
            $css = $selector . ' .tz-leaderprice-title{' . $title . '}' . $css;
        }

        $leader = self::fontCss($data['leader_font']);
        if ($data['leader_color'] !== '') {
            $leader .= 'color:' . $data['leader_color'] . ';';
        }
        if ($leader !== '') {
            $css .= $selector . ' .tz-leader-title{' . $leader . '}';
        }

        $price = self::fontCss($data['price_font']);
        if ($data['price_color'] !== '') {
            $price .= 'color:' . $data['price_color'] . ';';
        }
        if ($price !== '') {
            $css .= $selector . ' .tz-leader-price{' . $price . '}';
        }

        if ($data['card_style'] === 'custom') {
            $card = '';
            if ($data['card_color'] !== '') {
                $card .= 'color:' . $data['card_color'] . ';';
            }
            if ($data['card_background'] !== '') {
                $card .= 'background-color:' . $data['card_background'] . ';';
            }
            if ($data['border_color'] !== '') {
                $card .= 'border-color:' . $data['border_color'] . ';';
            }
            if ($data['border_radius'] !== '') {
                $card .= 'border-radius:' . $data['border_radius'] . 'px;';
            }
            if ($card !== '') {
                $css .= $selector . '{' . $card . '}';
            }

            $css .= self::boxCss($selector, $data['card_border_width'], 'border-{side}-width', 'border-style:solid;');
        }

        return $css . self::boxCss($selector, $data['leaderprice_margin'], 'margin-{side}');
    }
}
