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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Feature\Extension;

defined('_JEXEC') or die;

/**
 * Cleans the data of the feature boxes, when saved and again when shown
 * (records made by older versions were saved without checks).
 */
final class SafeContent
{
    const STANDARD_FONTS    = array('Verdana', 'Georgia', 'Arial', 'Impact', 'Tahoma', 'Trebuchet MS', 'Arial Black',
        'Times New Roman', 'Palatino Linotype', 'Lucida Sans Unicode', 'MS Serif', 'Comic Sans MS', 'Courier New',
        'Lucida Console');
    const ELEMENTS  = array('h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p');
    const SIZES     = array('xl', 'lg', 'md', 'sm', 'xs');
    const TYPES     = array('icon', 'image', 'heading', 'divider');
    const IMAGES    = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg');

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
     * An address: http, https, mailto, tel, an address of this site or an anchor.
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
     * An HTML element of the list, or the default one.
     */
    public static function element($value, string $default): string
    {
        $value = is_scalar($value) ? strtolower(trim((string) $value)) : '';

        return in_array($value, self::ELEMENTS, true) ? $value : $default;
    }

    /**
     * left, center, right or an empty string.
     */
    public static function align($value): string
    {
        $value = is_scalar($value) ? strtolower(trim((string) $value)) : '';

        return in_array($value, array('left', 'center', 'right'), true) ? $value : '';
    }

    /**
     * A column width as saved by the form (col-md-6), or an empty string.
     */
    public static function column($value, string $size): string
    {
        $value = is_scalar($value) ? strtolower(trim((string) $value)) : '';

        return preg_match('/^col-' . $size . '-(1[0-2]|[1-9])$/D', $value) ? $value : '';
    }

    /**
     * The Bootstrap 5 classes of the widths of the five screen sizes.
     *
     * @param   array  $widths  xl, lg, md, sm, xs => col-<size>-<n>
     */
    public static function columnClasses(array $widths): string
    {
        $classes = array();

        foreach (array_reverse(self::SIZES) as $size) {
            if (preg_match('/-(\d+)$/', $widths[$size] ?? '', $match)) {
                // The smallest size has no name in Bootstrap 5
                $classes[] = $size === 'xs' ? 'col-' . $match[1] : 'col-' . $size . '-' . $match[1];
            }
        }

        return implode(' ', $classes);
    }

    /**
     * A title: text with a few inline elements (line break, bold, italic, span with a class).
     */
    public static function inline($value): string
    {
        $filter = \Joomla\CMS\Filter\InputFilter::getInstance(
            array('b', 'strong', 'em', 'i', 'u', 'br', 'span', 'small', 'sup', 'sub', 'mark'), array('class'), 0, 0, 1
        );

        return trim((string) $filter->clean(is_scalar($value) ? (string) $value : '', 'html'));
    }

    /**
     * The content of a box: no script, style, embedded document, form or event attribute.
     */
    public static function html($value): string
    {
        $filter = \Joomla\CMS\Filter\InputFilter::getInstance(
            array('p', 'br', 'div', 'span', 'strong', 'b', 'em', 'i', 'u', 's', 'small', 'sub', 'sup', 'mark', 'blockquote',
                'pre', 'code', 'ul', 'ol', 'li', 'a', 'img', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'table', 'thead',
                'tbody', 'tfoot', 'tr', 'th', 'td', 'caption'),
            array('href', 'src', 'alt', 'title', 'width', 'height', 'colspan', 'rowspan', 'scope', 'class', 'target', 'rel'),
            0, 0, 1
        );

        return trim((string) $filter->clean(is_scalar($value) ? (string) $value : '', 'html'));
    }

    /**
     * The value of the image field: the address of an image, with the part Joomla adds for its media manager.
     */
    public static function image($value): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        $parts = explode('#', $value, 2);
        $path = self::url($parts[0]);

        if ($path === '' || strpos($path, '..') !== false
            || !in_array(strtolower(pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION)), self::IMAGES, true)) {
            return '';
        }

        if (isset($parts[1]) && preg_match('#^joomlaImage://[A-Za-z0-9_\-/.%?=&]+$#D', $parts[1])) {
            $path .= '#' . $parts[1];
        }

        return $path;
    }

    /**
     * The classes of an icon. A single name without a prefix is taken as a Font Awesome solid icon.
     */
    public static function iconClasses($value): string
    {
        $classes = self::classes($value);

        if ($classes !== '' && strpos($classes, ' ') === false && strpos($classes, 'fa') !== 0) {
            $classes = 'fa-solid fa-' . $classes;
        }

        return $classes;
    }

    private static function json_font($value): string
    {
        $font = self::font($value);

        return $font ? json_encode($font) : '';
    }

    private static function json_box($value): string
    {
        $box = self::box($value);

        return $box ? json_encode($box) : '';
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
            'title'                         => self::inline($raw['title'] ?? ''),
            'title_element'                 => self::element($raw['title_element'] ?? '', 'h3'),
            'title_font'                    => self::json_font($raw['title_font'] ?? ''),
            'title_color'                   => self::color($raw['title_color'] ?? ''),
            'title_margin_top'              => self::number($raw['title_margin_top'] ?? ''),
            'title_margin_bottom'           => self::number($raw['title_margin_bottom'] ?? ''),
            'feature_description'           => self::html($raw['feature_description'] ?? ''),
            'feature_description_font'      => self::json_font($raw['feature_description_font'] ?? ''),
            'feature_description_color'     => self::color($raw['feature_description_color'] ?? ''),
            'feature_description_padding'   => self::json_box($raw['feature_description_padding'] ?? ''),
            'feature_description_alignment' => self::align($raw['feature_description_alignment'] ?? ''),
        );

        foreach (self::SIZES as $size) {
            $out['feature_width_' . $size] = self::column($raw['feature_width_' . $size] ?? '', $size) ?: 'col-' . $size . '-12';
        }

        $out['custom_class'] = self::classes($raw['custom_class'] ?? '');
        $out['tzportfolio_addon_features'] = array();

        $items = $raw['tzportfolio_addon_features'] ?? array();
        $items = is_object($items) ? get_object_vars($items) : (is_array($items) ? $items : array());

        foreach ($items as $item) {
            if (!is_array($item) && !is_object($item)) {
                continue;
            }

            $item = self::item((array) $item);

            if ($item !== null) {
                $out['tzportfolio_addon_features']['tzportfolio_addon_features' . count($out['tzportfolio_addon_features'])] = $item;
            }
        }

        return $out;
    }

    /**
     * One feature box, or null when it has nothing to show.
     */
    public static function item(array $raw): ?array
    {
        $type = is_scalar($raw['feature_type'] ?? null) ? strtolower(trim((string) $raw['feature_type'])) : '';
        $type = in_array($type, self::TYPES, true) ? $type : 'image';
        $position = is_scalar($raw['feature_position'] ?? null) ? strtolower(trim((string) $raw['feature_position'])) : '';
        $target = is_scalar($raw['target'] ?? null) ? trim((string) $raw['target']) : '';

        $out = array('feature_type' => $type);

        $out['divider_color'] = self::color($raw['divider_color'] ?? '');
        $out['divider_width'] = self::number($raw['divider_width'] ?? '');
        $out['title'] = self::inline($raw['title'] ?? '');
        $out['title_element'] = self::element($raw['title_element'] ?? '', 'h3');
        $out['title_font'] = self::json_font($raw['title_font'] ?? '');

        foreach (array('title_color', 'title_color_hover') as $key) {
            $out[$key] = self::color($raw[$key] ?? '');
        }

        $out['title_margin_top'] = self::number($raw['title_margin_top'] ?? '');
        $out['title_margin_bottom'] = self::number($raw['title_margin_bottom'] ?? '');
        $out['title_image_icon_url'] = self::url($raw['title_image_icon_url'] ?? '');
        $out['target'] = $target === '_self' ? '_self' : '_blank';
        $out['feature_position'] = in_array($position, array('before', 'after', 'left', 'right'), true) ? $position : 'after';
        $out['feature_image'] = self::image($raw['feature_image'] ?? '');
        $out['feature_image_margin'] = self::json_box($raw['feature_image_margin'] ?? '');
        $out['feature_icon'] = self::classes($raw['feature_icon'] ?? '');
        $out['feature_icon_size'] = self::number($raw['feature_icon_size'] ?? '');

        foreach (array('feature_icon_color', 'feature_icon_color_hover', 'feature_icon_background', 'feature_icon_background_hover',
                     'feature_icon_border_color', 'feature_icon_border_color_hover') as $key) {
            $out[$key] = self::color($raw[$key] ?? '');
        }

        foreach (array('feature_icon_border_width', 'feature_icon_border_radius', 'feature_icon_margin_top',
                     'feature_icon_margin_bottom') as $key) {
            $out[$key] = self::number($raw[$key] ?? '');
        }

        $out['feature_icon_padding'] = self::json_box($raw['feature_icon_padding'] ?? '');
        $out['meta'] = self::inline($raw['meta'] ?? '');
        $out['meta_element'] = self::element($raw['meta_element'] ?? '', 'p');
        $out['meta_font'] = self::json_font($raw['meta_font'] ?? '');

        foreach (array('meta_color', 'meta_color_hover') as $key) {
            $out[$key] = self::color($raw[$key] ?? '');
        }

        $out['meta_margin_top'] = self::number($raw['meta_margin_top'] ?? '');
        $out['meta_margin_bottom'] = self::number($raw['meta_margin_bottom'] ?? '');
        $out['feature_content'] = self::html($raw['feature_content'] ?? '');
        $out['feature_content_font'] = self::json_font($raw['feature_content_font'] ?? '');

        foreach (array('feature_content_color', 'feature_content_color_hover', 'feature_content_background',
                     'feature_content_background_hover') as $key) {
            $out[$key] = self::color($raw[$key] ?? '');
        }

        $out['feature_content_padding'] = self::json_box($raw['feature_content_padding'] ?? '');
        $out['feature_alignment'] = self::align($raw['feature_alignment'] ?? '');

        foreach (self::SIZES as $size) {
            $out['desc_width_' . $size] = self::column($raw['desc_width_' . $size] ?? '', $size);
        }

        $out['feature_class'] = self::classes($raw['feature_class'] ?? '');
        $out['feature_button_text'] = self::text($raw['feature_button_text'] ?? '');
        $out['feature_button_url'] = self::url($raw['feature_button_url'] ?? '');
        $out['feature_button_font'] = self::json_font($raw['feature_button_font'] ?? '');

        foreach (array('feature_button_color', 'feature_button_color_hover', 'feature_button_background',
                     'feature_button_background_hover') as $key) {
            $out[$key] = self::color($raw[$key] ?? '');
        }

        $out['feature_button_border_radius'] = self::length($raw['feature_button_border_radius'] ?? '');
        $out['feature_button_padding'] = self::json_box($raw['feature_button_padding'] ?? '');
        $out['feature_button_margin'] = self::json_box($raw['feature_button_margin'] ?? '');

        foreach (self::SIZES as $size) {
            $out['feature_width_' . $size] = self::column($raw['feature_width_' . $size] ?? '', $size);
        }

        // A box with nothing in it is an empty row of the form
        $empty = $out['title'] === '' && $out['feature_content'] === '' && $out['meta'] === ''
            && $out['feature_button_text'] === ''
            && !($type === 'image' && $out['feature_image'] !== '') && !($type === 'icon' && $out['feature_icon'] !== '');

        return ($empty && $type !== 'divider') ? null : $out;
    }

    /**
     * Declarations of a title-like part: font, margins and color.
     */
    private static function partCss(array $data, string $prefix): string
    {
        $css = self::fontCss($data[$prefix . '_font']);

        if ($data[$prefix . '_margin_top'] !== '') {
            $css .= 'margin-top:' . $data[$prefix . '_margin_top'] . 'px;';
        }
        if ($data[$prefix . '_margin_bottom'] !== '') {
            $css .= 'margin-bottom:' . $data[$prefix . '_margin_bottom'] . 'px;';
        }
        if ($data[$prefix . '_color'] !== '') {
            $css .= 'color:' . $data[$prefix . '_color'] . ';';
        }

        return $css;
    }

    private static function rule(string $selector, string $declarations): string
    {
        return $declarations !== '' ? $selector . '{' . $declarations . '}' : '';
    }

    /**
     * The CSS of a record.
     *
     * @param   array   $data      The cleaned record
     * @param   string  $selector  The selector of the block
     */
    public static function css(array $data, string $selector): string
    {
        $css = self::rule($selector . ' .tz-addon-section-title', self::partCss($data, 'title'));

        $header = self::fontCss($data['feature_description_font']);
        $header .= $data['feature_description_color'] !== '' ? 'color:' . $data['feature_description_color'] . ';' : '';
        $css .= self::rule($selector . ' .tz-section-header', $header);
        $css .= self::boxCss($selector . ' .tz-section-header', $data['feature_description_padding'], 'padding-{side}');

        $i = 0;

        foreach ($data['tzportfolio_addon_features'] as $item) {
            $s = $selector . ' .tz-feature-item-' . $i++;
            $type = $item['feature_type'];

            if ($type === 'divider') {
                $divider = $item['divider_color'] !== '' ? 'border-color:' . $item['divider_color'] . ';opacity:1;' : '';
                $divider .= $item['divider_width'] !== '' ? 'border-top-width:' . $item['divider_width'] . 'px;' : '';
                $css .= self::rule($s . ' .tz-feature-addon-divider > hr', $divider);
                $css .= self::boxCss($s . ' .tz-media-content', $item['feature_content_padding'], 'padding-{side}');

                continue;
            }

            $css .= self::rule($s . ' .tz-feature-box-title', self::partCss($item, 'title'));

            if ($item['title_color_hover'] !== '') {
                $css .= self::rule($s . ':hover .tz-feature-box-title,' . $s . ':hover .tz-feature-box-title a',
                    'color:' . $item['title_color_hover'] . ';');
            }

            if ($type === 'heading') {
                $css .= self::rule($s . ' .tz-feature-box-meta', self::partCss($item, 'meta'));

                if ($item['meta_color_hover'] !== '') {
                    $css .= self::rule($s . ':hover .tz-feature-box-meta', 'color:' . $item['meta_color_hover'] . ';');
                }
            }

            $text = self::fontCss($item['feature_content_font']);
            $text .= $item['feature_content_color'] !== '' ? 'color:' . $item['feature_content_color'] . ';' : '';
            $css .= self::rule($s . ' .tz-addon-text', $text);

            if ($item['feature_content_color_hover'] !== '') {
                $css .= self::rule($s . ':hover .tz-addon-text', 'color:' . $item['feature_content_color_hover'] . ';');
            }

            if ($item['feature_content_background'] !== '') {
                $css .= self::rule($s . ' .tz-media-content', 'background-color:' . $item['feature_content_background'] . ';');
            }

            if ($item['feature_content_background_hover'] !== '') {
                $css .= self::rule($s . ':hover .tz-media-content',
                    'background-color:' . $item['feature_content_background_hover'] . ';');
            }

            $css .= self::boxCss($s . ' .tz-media-content', $item['feature_content_padding'], 'padding-{side}');

            if ($type === 'icon' && $item['feature_icon'] !== '') {
                $margin = $item['feature_icon_margin_top'] !== '' ? 'margin-top:' . $item['feature_icon_margin_top'] . 'px;' : '';
                $margin .= $item['feature_icon_margin_bottom'] !== '' ? 'margin-bottom:' . $item['feature_icon_margin_bottom'] . 'px;' : '';
                $css .= self::rule($s . ' .tz-icon', $margin);

                $icon = $item['feature_icon_color'] !== '' ? 'color:' . $item['feature_icon_color'] . ';' : '';
                $icon .= $item['feature_icon_background'] !== '' ? 'background-color:' . $item['feature_icon_background'] . ';' : '';
                $icon .= $item['feature_icon_border_color'] !== ''
                    ? 'border-style:solid;border-color:' . $item['feature_icon_border_color'] . ';' : '';
                $icon .= 'border-width:' . ($item['feature_icon_border_width'] !== '' ? $item['feature_icon_border_width'] : '0') . 'px;';
                $icon .= $item['feature_icon_border_radius'] !== '' ? 'border-radius:' . $item['feature_icon_border_radius'] . 'px;' : '';
                $css .= self::rule($s . ' .tz-icon-container', $icon);
                $css .= self::boxCss($s . ' .tz-icon-container', $item['feature_icon_padding'], 'padding-{side}');

                if ($item['feature_icon_size'] !== '' && (float) $item['feature_icon_size'] > 0) {
                    $size = $item['feature_icon_size'] . 'px';
                    $css .= self::rule($s . ' .tz-icon-container > i',
                        'font-size:' . $size . ';width:' . $size . ';height:' . $size . ';line-height:' . $size . ';');
                }

                $hover = $item['feature_icon_color_hover'] !== '' ? 'color:' . $item['feature_icon_color_hover'] . ';' : '';
                $hover .= $item['feature_icon_background_hover'] !== ''
                    ? 'background-color:' . $item['feature_icon_background_hover'] . ';' : '';
                $hover .= $item['feature_icon_border_color_hover'] !== ''
                    ? 'border-color:' . $item['feature_icon_border_color_hover'] . ';' : '';
                $css .= self::rule($s . ':hover .tz-icon-container', $hover);
            }

            if ($type === 'image' && $item['feature_image'] !== '') {
                $css .= self::boxCss($s . ' .tz-img-container', $item['feature_image_margin'], 'margin-{side}');
            }

            if ($item['feature_button_text'] !== '' && ($type === 'icon' || $type === 'image')) {
                $button = self::fontCss($item['feature_button_font']);
                $button .= $item['feature_button_color'] !== '' ? 'color:' . $item['feature_button_color'] . ';' : '';
                $button .= $item['feature_button_background'] !== ''
                    ? 'background-color:' . $item['feature_button_background'] . ';border-color:' . $item['feature_button_background'] . ';' : '';
                $button .= $item['feature_button_border_radius'] !== ''
                    ? 'border-radius:' . $item['feature_button_border_radius']
                        . (preg_match('/\d$/', $item['feature_button_border_radius']) ? 'px' : '') . ';' : '';
                $css .= self::rule($s . ' .tz-btn', $button);
                $css .= self::boxCss($s . ' .tz-btn', $item['feature_button_padding'], 'padding-{side}');
                $css .= self::boxCss($s . ' .tz-btn', $item['feature_button_margin'], 'margin-{side}');

                $hover = $item['feature_button_color_hover'] !== '' ? 'color:' . $item['feature_button_color_hover'] . ';' : '';
                $hover .= $item['feature_button_background_hover'] !== ''
                    ? 'background-color:' . $item['feature_button_background_hover'] . ';border-color:'
                        . $item['feature_button_background_hover'] . ';' : '';
                $css .= self::rule($s . ' .tz-btn:hover,' . $s . ' .tz-btn:focus', $hover);
            }
        }

        return $css;
    }

    /**
     * Every font value of a record, for the web fonts to load.
     */
    public static function fonts(array $data): array
    {
        $fonts = array($data['title_font'], $data['feature_description_font']);

        foreach ($data['tzportfolio_addon_features'] as $item) {
            foreach (array('title_font', 'meta_font', 'feature_content_font', 'feature_button_font') as $key) {
                $fonts[] = $item[$key];
            }
        }

        return array_values(array_filter($fonts));
    }
}
