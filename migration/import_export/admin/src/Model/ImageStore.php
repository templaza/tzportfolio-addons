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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Migration\Import_export\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Image\Image;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

/**
 * Copies images to the folders of the media types Image and Image Gallery and makes their sizes.
 */
class ImageStore
{
    private const TYPES  = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];

    private const FOLDER = 'images/tz_portfolio';

    private const LIMIT  = 20 * 1024 * 1024;

    /**
     * The image of an article.
     *
     * @param   string  $address  A path on this site or an http(s) address
     * @param   string  $name     The name of the new file
     * @param   string  $current  The image the article has
     *
     * @return  string  The address for the article, empty when it is not an image
     */
    public function article(string $address, string $name, string $current): string
    {
        $path = $this->localPath($address);

        // Exported and imported again: it is already in place
        if ($path !== '' && $current !== '' && in_array($path, [$current, $this->sized($current, 'o')], true)) {
            return $current;
        }

        return $this->copy($address, $path, function (string $file, string $extension) use ($name) {
            $target = self::FOLDER . '/' . $name . '.' . $extension;
            $this->store($file, $this->sized($target, 'o'), $target, $this->sizes('image', 'image_size'));

            return $target;
        });
    }

    /**
     * An image of a gallery.
     *
     * @return  string  The name of the file, empty when it is not an image
     */
    public function gallery(string $address, int $article): string
    {
        $folder = self::FOLDER . '/image_gallery/' . $article;
        $path   = $this->localPath($address);

        if ($path !== '' && dirname($path) === $folder && is_file(JPATH_ROOT . '/' . $path)) {
            return basename($path);
        }

        return $this->copy($address, $path, function (string $file, string $extension) use ($address, $folder) {
            $base = pathinfo(rawurldecode((string) parse_url($address, PHP_URL_PATH)), PATHINFO_FILENAME);
            $name = (OutputFilter::stringURLSafe($base) ?: 'image') . '.' . $extension;

            // The same image of an earlier import is replaced, another one with this name gets a number
            for ($i = 2; is_file(JPATH_ROOT . '/' . $folder . '/' . $name) && md5_file(JPATH_ROOT . '/' . $folder . '/' . $name) !== md5_file($file); $i++) {
                $name = (OutputFilter::stringURLSafe($base) ?: 'image') . '-' . $i . '.' . $extension;
            }

            $this->store($file, $folder . '/' . $name, $folder . '/resize/' . $name, $this->sizes('image_gallery', 'image_gallery_size'));

            return $name;
        });
    }

    /**
     * The path of an image of this site, or an empty text.
     */
    private function localPath(string $address): string
    {
        $address = explode('#', $address, 2)[0];

        if (str_starts_with($address, Uri::root())) {
            $address = rawurldecode(substr($address, strlen(Uri::root())));
        }

        $address = ltrim(str_replace('\\', '/', $address), '/');

        return preg_match('#^(?:[a-z][a-z0-9+.-]*:|.*\.\.)#i', $address) ? '' : $address;
    }

    /**
     * Gets the image as a file and gives it to the callback, if it really is an image.
     */
    private function copy(string $address, string $path, callable $save): string
    {
        $temporary = '';

        try {
            if ($path !== '') {
                $file = JPATH_ROOT . '/' . $path;
            } elseif (preg_match('#^https?://#i', $address)) {
                $response = HttpFactory::getHttp()->get($address, [], 20);
                $body     = (string) $response->getBody();

                if ($response->getStatusCode() !== 200 || $body === '' || strlen($body) > self::LIMIT) {
                    return '';
                }

                $file = $temporary = Factory::getApplication()->get('tmp_path') . '/tz_import_' . bin2hex(random_bytes(8)) . '.tmp';
                file_put_contents($file, $body);
            } else {
                return '';
            }

            $info = is_file($file) && filesize($file) <= self::LIMIT ? @getimagesize($file) : false;

            return $info && isset(self::TYPES[$info[2]]) ? $save($file, self::TYPES[$info[2]]) : '';
        } catch (\Throwable $e) {
            return '';
        } finally {
            if ($temporary !== '') {
                @unlink($temporary);
            }
        }
    }

    /**
     * Copies the original and makes the other sizes. A size is never larger than the original.
     */
    private function store(string $file, string $original, string $target, array $sizes): void
    {
        foreach ([$original, $target] as $path) {
            $folder = dirname(JPATH_ROOT . '/' . $path);

            if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
                throw new \RuntimeException($folder);
            }
        }

        if (!copy($file, JPATH_ROOT . '/' . $original)) {
            throw new \RuntimeException($original);
        }

        $type = getimagesize($file)[2];

        foreach ($sizes as $prefix => $width) {
            $image  = new Image($file);
            $width  = min($width, $image->getWidth());
            $height = max(1, (int) round($image->getHeight() * $width / $image->getWidth()));
            $image->resize($width, $height, false)->toFile(JPATH_ROOT . '/' . $this->sized($target, $prefix), $type);
        }
    }

    private function sized(string $path, string $size): string
    {
        $dot = strrpos($path, '.');

        return $dot === false ? $path : substr($path, 0, $dot) . '_' . $size . substr($path, $dot);
    }

    /**
     * The sizes in the options of a media type.
     *
     * @return  int[]  prefix => width
     */
    private function sizes(string $addon, string $option): array
    {
        $params = new Registry(AddonHelper::getPlugin('mediatype', $addon)->params ?? null);
        $value  = $params->get($option);
        $sizes  = [];

        if (is_string($value) && preg_match_all('/\{.*?\}/', $value, $match)) {
            $value = $match[0];
        }

        foreach ((array) $value as $size) {
            $size = is_string($size) ? json_decode($size) : (object) $size;

            if (!empty($size->image_name_prefix) && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $size->image_name_prefix) && (int) ($size->width ?? 0) > 0) {
                $sizes[$size->image_name_prefix] = (int) $size->width;
            }
        }

        return $sizes;
    }
}
