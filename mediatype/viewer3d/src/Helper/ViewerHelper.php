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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Site\Helper\ArticleHelper;

/**
 * Reads and checks what is stored with an article, and prints it.
 */
class ViewerHelper
{
    public const TYPES = ['model', 'panorama', 'spin'];

    private const IMAGES = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    private const MAX_FRAMES = 200;

    public const ROOT = 'components/com_tz_portfolio/add-ons/mediatype/viewer3d';

    /**
     * A file inside the folder images of the site, or an empty string.
     *
     * @param   string    $path        As typed or as the media field stores it
     * @param   string[]  $extensions  Allowed extensions
     */
    public static function file($path, array $extensions): string
    {
        $path = \is_string($path) ? ltrim(str_replace('\\', '/', rawurldecode(explode('#', trim($path))[0])), '/') : '';

        if (!str_starts_with($path, 'images/') || !\in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true)) {
            return '';
        }

        $root = realpath(JPATH_ROOT . '/images');
        $file = realpath(JPATH_ROOT . '/' . $path);

        // The path is stored without parts such as ".."
        return $root && $file && is_file($file) && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
            ? 'images/' . str_replace('\\', '/', substr($file, \strlen($root) + 1)) : '';
    }

    public static function model($path): string
    {
        return self::file($path, ['glb']);
    }

    public static function image($path): string
    {
        return self::file($path, self::IMAGES);
    }

    /**
     * The first view as the script reads it: camera of a model, or pitch, yaw and width of a panorama.
     */
    public static function view(string $type, $view): string
    {
        $number  = '-?\d{1,5}(\.\d{1,4})?';
        $pattern = $type === 'model' ? "/^{$number}rad {$number}rad {$number}m$/" : "/^$number $number $number$/";

        return $type !== 'spin' && \is_string($view) && preg_match($pattern, $view) ? $view : '';
    }

    /**
     * What the viewer needs, or null when a file is missing.
     *
     * @return  object|null  type, files (paths), start (number of the first frame), view and title
     */
    public static function prepare($data): ?object
    {
        $data  = \is_object($data) ? $data : new \stdClass();
        $type  = \in_array($data->type ?? '', self::TYPES, true) ? $data->type : 'model';
        $start = 0;

        if ($type === 'model') {
            $files = [self::model($data->model ?? '')];
        } else {
            $files = [self::image($data->image ?? '')];
        }

        if ($type === 'spin' && $files[0] !== '') {
            [$files, $start] = self::frames($files[0]);
        }

        if ($files[0] === '' || ($type === 'spin' && \count($files) < 2)) {
            return null;
        }

        return (object) [
            'type'  => $type,
            'files' => $files,
            'start' => $start,
            'view'  => self::view($type, $data->view ?? ''),
            'title' => \is_string($data->title ?? null) ? trim($data->title) : '',
        ];
    }

    /**
     * The photos of a turntable: chair-01.jpg stands for chair-02.jpg, chair-03.jpg and so on in the same folder.
     *
     * @return  array  The paths, and the position of the given one
     */
    public static function frames(string $first): array
    {
        $folder = \dirname($first);
        $name   = basename($first);
        $parts  = preg_match('/^(.*?)(\d+)(\D*)$/', $name, $match) ? $match : null;
        $files  = [];

        foreach ($parts ? (scandir(JPATH_ROOT . '/' . $folder) ?: []) : [] as $file) {
            if (preg_match('/^' . preg_quote($parts[1], '/') . '\d+' . preg_quote($parts[3], '/') . '$/', $file)) {
                $files[] = $file;
            }
        }

        natsort($files);
        $files    = \array_slice(array_values($files), 0, self::MAX_FRAMES);
        $position = array_search($name, $files, true);

        return $position === false ? [[$first], 0] : [array_map(static fn($file) => $folder . '/' . $file, $files), $position];
    }

    /**
     * The main image of the article in one of its sizes, or an empty string.
     */
    public static function poster($media, string $size = 'o'): string
    {
        $url = \is_object($media) && \is_string($media->image->url ?? null) ? $media->image->url : '';
        $ext = pathinfo($url, PATHINFO_EXTENSION);

        if ($ext === '') {
            return '';
        }

        foreach (array_unique([$size, 'o']) as $prefix) {
            $path = ArticleHelper::convertImageLegacy(substr($url, 0, -\strlen($ext) - 1) . '_' . $prefix . '.' . $ext);

            if (is_file(JPATH_ROOT . '/' . $path)) {
                return $path;
            }
        }

        return is_file(JPATH_ROOT . '/' . $url) ? $url : '';
    }

    /**
     * Address of a file: names may have spaces and other characters.
     */
    public static function url(string $path): string
    {
        return Uri::root(true) . '/' . implode('/', array_map('rawurlencode', explode('/', $path)));
    }

    /**
     * An image in a list with a mark, or a box with the mark when the article has no main image.
     */
    public static function listing(object $viewer, string $html, $article): string
    {
        $esc   = static fn($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false);
        $label = $viewer->type === 'model' ? '3D' : '360°';

        // More items can arrive by AJAX in a page without the styles of this add-on, so they are inline
        $badge = '<span class="tp-3d-badge" style="position:absolute;inset-block-end:12px;inset-inline-start:12px;z-index:1;padding:4px 10px;'
            . 'border-radius:99px;background:rgba(17,17,17,.72);color:#fff;font-size:12px;font-weight:600;line-height:1.4;pointer-events:none">'
            . $label . '</span>';

        if ($html === '') {
            $html = '<div class="tz_portfolio_image"><a href="' . $esc($article->link ?? '') . '" aria-label="' . $esc($article->title ?? '')
                . '" style="display:block;aspect-ratio:4/3;background:rgba(127,127,127,.14)"></a></div>';
        }

        return '<div class="tp-3d-item" style="position:relative">' . $html . $badge . '</div>';
    }

    /**
     * The viewer. The browser loads the library and the file when a visitor starts it.
     */
    public static function render(object $viewer, $params, string $poster, string $title): string
    {
        $esc    = static fn($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
        $ratio  = (string) $params->get('mt_viewer3d_ratio', '16/9');
        $color  = (string) $params->get('mt_viewer3d_background', '');
        $auto   = $params->get('mt_viewer3d_start', 'click') === 'auto' || $poster === '';
        $name   = $viewer->title !== '' ? $viewer->title : $title;
        $config = [
            'type'   => $viewer->type,
            'files'  => array_map([self::class, 'url'], $viewer->files),
            'start'  => $viewer->start,
            'view'   => $viewer->view,
            'title'  => $name,
            'auto'   => $auto,
            'rotate' => (bool) $params->get('mt_viewer3d_rotate', 1),
            'zoom'   => (bool) $params->get('mt_viewer3d_zoom', 1),
            'ar'     => (bool) $params->get('mt_viewer3d_ar', 1),
        ];

        $style = '--tp-3d-ratio:' . (preg_match('#^\d{1,2}/\d{1,2}$#', $ratio) ? $ratio : '16/9')
            . (preg_match('/^#[0-9a-f]{3,8}$/i', $color) ? ';--tp-3d-bg:' . $color : '');
        $label = Text::_('PLG_MEDIATYPE_VIEWER3D_START_' . strtoupper($viewer->type));

        return '<div class="tp-3d tp-3d--' . $viewer->type . '" style="' . $style . '" data-tp-3d="'
            . $esc(json_encode($config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '">'
            . '<div class="tp-3d-stage"></div>'
            . ($poster !== '' ? '<img class="tp-3d-poster" src="' . $esc(self::url($poster)) . '" alt="' . $esc($name) . '">' : '')
            . '<button type="button" class="tp-3d-start"' . ($auto ? ' hidden' : '') . '><span>' . $esc($label) . '</span></button>'
            . '<p class="tp-3d-message" role="status" hidden></p>'
            . '<noscript><p class="tp-3d-message">' . $esc(Text::_('PLG_MEDIATYPE_VIEWER3D_NO_SCRIPT')) . '</p></noscript>'
            . '</div>';
    }

    /**
     * @param   string  $script  The script of the page, relative to the add-on
     */
    public static function loadAssets(string $script = 'js/viewer3d.js'): void
    {
        $wa = Factory::getApplication()->getDocument()->getWebAssetManager();

        $wa->registerAndUseStyle('tz_portfolio.viewer3d', self::ROOT . '/css/viewer3d.css', ['version' => 'auto', 'relative' => false]);
        $wa->registerAndUseScript('tz_portfolio.viewer3d', self::ROOT . '/' . $script, ['version' => 'auto', 'relative' => false], ['type' => 'module'], ['core']);

        foreach (['LOADING', 'FAILED', 'NO_WEBGL', 'TURN', 'FRAME', 'PANORAMA', 'ZOOM_IN', 'ZOOM_OUT', 'FULLSCREEN'] as $key) {
            Text::script('PLG_MEDIATYPE_VIEWER3D_JS_' . $key);
        }
    }
}
