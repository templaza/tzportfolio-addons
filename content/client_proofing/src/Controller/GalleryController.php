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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\ImageHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnController;

/**
 * The page of the client. It is a page of its own, without the template and the menus of the site,
 * and the request ends here: a page cache must not keep it for somebody else.
 */
class GalleryController extends AddOnController
{
    /**
     * The gallery of the link, or null. A wrong link never says what is wrong with it.
     */
    private function gallery(): ?object
    {
        $gallery = GalleryHelper::load($this->input->getInt('id'));

        return $gallery && $gallery->key !== '' && hash_equals($gallery->key, (string) $this->input->get->getString('key', '')) ? $gallery : null;
    }

    public function show(string $error = ''): void
    {
        $gallery = $this->gallery();
        $gate    = $gallery ? GalleryHelper::gate($gallery) : 'missing';
        $view    = $this->getView('gallery', 'html', '', ['base_path' => $this->basePath, 'layout' => $gate === '' ? 'default' : 'gate']);

        $view->gallery = $gallery;
        $view->gate    = $gate;
        $view->error   = $error;

        ob_start();
        $view->display();
        $html = ob_get_clean();

        while (ob_get_level()) {
            ob_end_clean();
        }

        if ($gate === 'missing') {
            $this->app->setHeader('status', '404 Not Found', true);
        }

        $this->app->setHeader('Content-Type', 'text/html; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->setHeader('Referrer-Policy', 'same-origin', true);
        $this->app->setHeader('X-Robots-Tag', 'noindex, nofollow', true);
        $this->app->setHeader('X-Frame-Options', 'SAMEORIGIN', true);
        $this->app->sendHeaders();
        echo $html;
        $this->app->close();
    }

    /**
     * Checks the password.
     */
    public function open(): void
    {
        $gallery = $this->gallery();
        $error   = '';

        if ($gallery && $this->input->getMethod() === 'POST' && GalleryHelper::gate($gallery) === 'password') {
            try {
                if (!Session::checkToken()) {
                    throw new \RuntimeException(Text::_('JINVALID_TOKEN_NOTICE'));
                }

                GalleryHelper::unlock($gallery, (string) $this->input->post->get('password', '', 'raw'));
            } catch (\RuntimeException $e) {
                $error = $e->getMessage();
            }
        }

        if ($error !== '' || !$gallery) {
            $this->show($error);
        }

        $this->app->redirect(GalleryHelper::url($gallery));
    }

    public function photo(): void
    {
        $gallery = $this->gallery();

        if (!$gallery || GalleryHelper::gate($gallery) !== '') {
            $this->app->setHeader('status', '403 Forbidden', true);
            $this->app->sendHeaders();
            $this->app->close();
        }

        ImageHelper::send($gallery, $this->input->getCmd('photo', ''), $this->input->getCmd('size', 's'));
    }

    /**
     * Keeps the session while the client looks at the photos.
     */
    public function ping(): void
    {
        $this->answer(true, '');
    }

    /**
     * Stores hearts and notes, and with "submit" ends the selection.
     *
     * The script sends only what changed: data = {photo: {chosen, note}}. The form without the
     * script sends everything.
     */
    public function save(): void
    {
        $post   = $this->input->post;
        $submit = $post->getInt('submit') === 1;

        try {
            $gallery = $this->gallery();

            if (!$gallery || $this->input->getMethod() !== 'POST') {
                throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_LINK'));
            }

            if (!Session::checkToken() || GalleryHelper::gate($gallery) !== '') {
                throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_SESSION'));
            }

            if ($post->getInt('all') === 1) {
                $chosen = (array) $post->get('chosen', [], 'array');
                $notes  = (array) $post->get('notes', [], 'array');
                $data   = [];

                foreach ($gallery->photos as $photo) {
                    $data[$photo->id] = ['chosen' => in_array($photo->id, $chosen, true), 'note' => $notes[$photo->id] ?? $photo->note];
                }
            } else {
                $data = json_decode((string) $post->get('data', '', 'raw'), true);
                $data = is_array($data) ? $data : [];
            }

            $reply   = $post->get('reply', '', 'raw');
            $gallery = GalleryHelper::change($gallery->id, static function ($gallery) use ($data, $reply, $submit) {
                if ($gallery->status !== 'open') {
                    throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_SENT'));
                }

                foreach ($gallery->photos as $photo) {
                    if (is_array($change = $data[$photo->id] ?? null)) {
                        $photo->chosen = isset($change['chosen']) ? (bool) $change['chosen'] : $photo->chosen;
                        $photo->note   = isset($change['note']) ? SafeContent::line($change['note'], 1000, true) : $photo->note;
                    }
                }

                $count = count(GalleryHelper::chosen($gallery));

                if ($gallery->limit && $count > $gallery->limit) {
                    throw new \RuntimeException(Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_ERROR_LIMIT', $gallery->limit));
                }

                if ($submit) {
                    if (!$count) {
                        throw new \RuntimeException(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_NONE'));
                    }

                    $gallery->status    = 'submitted';
                    $gallery->submitted = Factory::getDate()->toSql();
                    $gallery->reply     = SafeContent::line($reply, 5000, true);
                }
            });
        } catch (\RuntimeException $e) {
            $this->answer(false, $e->getMessage());
        }

        if ($submit) {
            GalleryHelper::notify($gallery);
        }

        $this->answer(true, Text::_('PLG_CONTENT_CLIENT_PROOFING_' . ($submit ? 'THANKS' : 'SAVED')), count(GalleryHelper::chosen($gallery)));
    }

    /**
     * JSON for the script, the page again without it.
     */
    private function answer(bool $success, string $message, int $count = 0): void
    {
        if ($this->input->server->getString('HTTP_X_REQUESTED_WITH') !== 'XMLHttpRequest') {
            $this->show($success ? '' : $message);
        }

        while (ob_get_level()) {
            ob_end_clean();
        }

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo json_encode(['success' => $success, 'message' => $message, 'count' => $count]);
        $this->app->close();
    }
}
