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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\Folder;

/**
 * The previews of the photos. The original stays on the computer of the owner: the browser sends a
 * smaller copy, and this class makes it into two JPG files.
 *
 * The files are only sent after the check of the link, the password and the date. The folder has a
 * random name and is closed for the web server too.
 */
class ImageHelper
{
    public const SIZES = ['l' => 2048, 's' => 640];

    private const BASE = JPATH_ROOT . '/images/tz_portfolio/client_proofing';

    private static function folder(object $gallery): string
    {
        if ($gallery->folder === '') {
            throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_SAVE'));
        }

        return self::BASE . '/' . $gallery->folder;
    }

    private static function file(object $gallery, string $photo, string $size): string
    {
        return self::folder($gallery) . '/' . $photo . '-' . $size . '.jpg';
    }

    /**
     * Stores the previews of an uploaded photo.
     *
     * @param   object  $gallery  The gallery
     * @param   array   $upload   The file of the request
     * @param   string  $id       The id of the new photo
     *
     * @return  int[]  The width and the height
     */
    public static function store(object $gallery, array $upload, string $id): array
    {
        $file = (string) ($upload['tmp_name'] ?? '');

        if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file)) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_UPLOAD'));
        }

        $info = @getimagesize($file);

        // The browser sends at most 2048 pixels. The limit protects the memory of the server
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 24000000
            || !$source = @imagecreatefromstring((string) file_get_contents($file))) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_IMAGE'));
        }

        $folder = self::folder($gallery);

        if (!is_dir($folder) && !Folder::create($folder)) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_FOLDER'));
        }

        if (!is_file(self::BASE . '/.htaccess')) {
            file_put_contents(self::BASE . '/.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
            file_put_contents(self::BASE . '/index.html', '<!DOCTYPE html><title></title>');
        }

        $size = [];

        foreach (self::SIZES as $name => $edge) {
            $scale  = min(1, $edge / max($info[0], $info[1]));
            $width  = max(1, (int) round($info[0] * $scale));
            $height = max(1, (int) round($info[1] * $scale));
            $image  = imagecreatetruecolor($width, $height);
            imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
            imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);

            if ($gallery->watermark) {
                self::watermark($image, $gallery->watermark_text ?: (string) Factory::getApplication()->get('sitename'));
            }

            imageinterlace($image, true);

            if (!imagejpeg($image, self::file($gallery, $id, $name), $name === 'l' ? 85 : 80)) {
                self::remove($gallery, $id);

                throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_FOLDER'));
            }

            $size = $size ?: [$width, $height];
            unset($image);
        }

        return $size;
    }

    /**
     * Writes the text all over the image, with the font of the watermark of TZ Portfolio.
     */
    private static function watermark(\GdImage $image, string $text): void
    {
        $font = JPATH_ROOT . '/media/com_tz_portfolio/fonts/arial.ttf';

        if (!function_exists('imagettftext') || !is_file($font)) {
            throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_WATERMARK'));
        }

        $width  = imagesx($image);
        $height = imagesy($image);
        $size   = max(9, max($width, $height) / 48);
        $box    = imagettfbbox($size, 0, $font, $text);
        $stepX  = (int) (($box[2] - $box[0]) * 0.9 + $size * 5);
        $stepY  = (int) ($size * 8);
        $light  = imagecolorallocatealpha($image, 255, 255, 255, 72);
        $dark   = imagecolorallocatealpha($image, 0, 0, 0, 100);
        $shift  = max(1, (int) round($size / 16));

        for ($y = $stepY, $row = 0; $y < $height + $width / 2; $y += $stepY, $row++) {
            for ($x = $row % 2 ? -$stepX : (int) (-$stepX / 2); $x < $width; $x += $stepX) {
                imagettftext($image, $size, 24, $x + $shift, $y + $shift, $dark, $font, $text);
                imagettftext($image, $size, 24, $x, $y, $light, $font, $text);
            }
        }
    }

    public static function remove(object $gallery, string $photo): void
    {
        foreach (array_keys(self::SIZES) as $size) {
            $file = self::file($gallery, $photo, $size);

            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    /**
     * Removes all previews of a gallery.
     */
    public static function clear(object $gallery): void
    {
        if ($gallery->folder !== '' && is_dir(self::folder($gallery))) {
            Folder::delete(self::folder($gallery));
        }
    }

    /**
     * Sends a preview and ends the request.
     */
    public static function send(object $gallery, string $photo, string $size): void
    {
        $app  = Factory::getApplication();
        $file = GalleryHelper::photo($gallery, $photo) && isset(self::SIZES[$size]) ? self::file($gallery, $photo, $size) : '';

        while (ob_get_level()) {
            ob_end_clean();
        }

        if ($file === '' || !is_file($file)) {
            $app->setHeader('status', '404 Not Found', true);
            $app->sendHeaders();
            $app->close();
        }

        // Many photos load at once: do not let them wait for each other
        $app->getSession()->close();
        $app->allowCache(true);
        $app->setHeader('Content-Type', 'image/jpeg', true);
        $app->setHeader('Content-Length', (string) filesize($file), true);
        $app->setHeader('Cache-Control', 'private, max-age=3600', true);
        $app->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT', true);
        $app->setHeader('Pragma', '', true);
        $app->setHeader('X-Robots-Tag', 'noindex', true);
        $app->sendHeaders();
        readfile($file);
        $app->close();
    }
}
