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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\ImageHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnDataController;

/**
 * Adds and removes photos, and gives the list of the chosen files.
 */
class GalleryController extends AddOnDataController
{
    protected $default_view = 'galleries';

    private function allowed(string $method = 'post'): bool
    {
        $user = $this->app->getIdentity();

        return ($method === '' || Session::checkToken($method)) && $user->authorise('core.manage', 'com_tz_portfolio')
            && $user->authorise('core.manage', 'com_tz_portfolio.addon.' . (int) $this->addon->id);
    }

    public function photo(): void
    {
        $gallery = $this->allowed('') ? GalleryHelper::load($this->input->getInt('id')) : null;

        if (!$gallery) {
            $this->app->setHeader('status', '403 Forbidden', true);
            $this->app->sendHeaders();
            $this->app->close();
        }

        ImageHelper::send($gallery, $this->input->getCmd('photo', ''), 's');
    }

    /**
     * Takes one photo.
     */
    public function upload(): void
    {
        $this->run(function () {
            $gallery = GalleryHelper::load($this->input->getInt('id'));
            $name    = SafeContent::fileName($this->input->post->get('name', '', 'raw'));

            if (!$gallery || $name === '') {
                throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_UPLOAD'));
            }

            $check = static function ($gallery) use ($name) {
                // The list for the owner has only the names, so a name is used once
                if (in_array(mb_strtolower($name), array_map(static fn($photo) => mb_strtolower($photo->name), $gallery->photos), true)) {
                    throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_EXISTS'));
                }

                if (count($gallery->photos) >= SafeContent::PHOTOS) {
                    throw new \RuntimeException(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_ERROR_MANY', SafeContent::PHOTOS));
                }
            };
            $check($gallery);

            $id   = bin2hex(random_bytes(8));
            $size = ImageHelper::store($gallery, (array) $this->input->files->get('photo', [], 'raw'), $id);

            try {
                GalleryHelper::change($gallery->id, static function ($gallery) use ($check, $id, $name, $size) {
                    $check($gallery);
                    $gallery->photos[] = (object) ['id' => $id, 'name' => $name, 'width' => $size[0], 'height' => $size[1]];
                });
            } catch (\Throwable $e) {
                ImageHelper::remove($gallery, $id);

                throw $e;
            }

            return ['id' => $id, 'name' => $name];
        });
    }

    public function remove(): void
    {
        $this->run(function () {
            $photo   = $this->input->post->getCmd('photo', '');
            $gallery = GalleryHelper::change($this->input->getInt('id'), static function ($gallery) use ($photo) {
                if (!GalleryHelper::photo($gallery, $photo)) {
                    throw new \RuntimeException(Text::_('JERROR_NO_ITEMS_SELECTED'));
                }

                $gallery->photos = array_values(array_filter($gallery->photos, static fn($item) => $item->id !== $photo));
            });
            ImageHelper::remove($gallery, $photo);

            return ['id' => $photo];
        });
    }

    /**
     * The chosen files and the notes as a CSV file.
     */
    public function export(): void
    {
        $gallery = $this->allowed('get') ? GalleryHelper::load($this->input->getInt('id')) : null;

        if (!$gallery) {
            $this->app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true)
            ->setHeader('Content-Disposition', 'attachment; filename="selection-' . $gallery->id . '.csv"', true)
            ->setHeader('Cache-Control', 'no-store', true)
            ->sendHeaders();

        $file = fopen('php://output', 'w');
        // Tells Excel that the file is UTF-8
        fwrite($file, "\xEF\xBB\xBF");
        $rows = [[Text::_('PLG_CONTENT_CLIENT_PROOFING_FILE'), Text::_('PLG_CONTENT_CLIENT_PROOFING_CHOSEN'), Text::_('PLG_CONTENT_CLIENT_PROOFING_NOTE_LABEL')]];

        foreach ($gallery->photos as $photo) {
            if ($photo->chosen || $photo->note !== '') {
                $rows[] = [$photo->name, Text::_($photo->chosen ? 'JYES' : 'JNO'), $photo->note];
            }
        }

        foreach ($rows as $row) {
            // A spreadsheet would run a text that starts like a formula
            fputcsv($file, array_map(static fn($cell) => preg_match('/^\s*[=+\-@]/', $cell) ? "'" . $cell : $cell, $row), ',', '"', '');
        }

        fclose($file);
        $this->app->close();
    }

    private function run(callable $step): void
    {
        try {
            if (!$this->allowed()) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'));
            }

            $answer = ['success' => true] + $step();
        } catch (\RuntimeException $e) {
            $answer = ['success' => false, 'message' => $e->getMessage()];
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo json_encode($answer);
        $this->app->close();
    }
}
