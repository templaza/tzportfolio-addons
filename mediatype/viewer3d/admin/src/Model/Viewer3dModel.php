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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnAdminModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Site\Helper\ViewerHelper;

class Viewer3dModel extends AddOnAdminModel
{
    private const FOLDER = COM_TZ_PORTFOLIO_IMAGES_BASE . '/viewer3d';

    /**
     * Saves the files with the media of the article.
     *
     * @param   object  $data  Table of the article, already stored
     */
    public function save($data)
    {
        $app   = Factory::getApplication();
        $name  = $this->getName();
        $form  = $app->getInput()->get('jform', [], 'array')['media'][$name] ?? null;
        $files = $app->getInput()->files->get('jform', [], 'raw');
        $file  = $files['media'][$name]['model_file'] ?? null;

        // A form without this tab changes nothing
        if (!\is_array($form)) {
            return true;
        }

        $text  = static fn(string $key) => \is_scalar($form[$key] ?? null) ? trim((string) $form[$key]) : '';
        $old   = (new Registry($data->media ?? ''))->get($name);
        $old   = ViewerHelper::model($old->model ?? '');
        $model = ViewerHelper::model($text('model'));
        $image = ViewerHelper::image($text('image'));
        $type  = \in_array($text('type'), ViewerHelper::TYPES, true) ? $text('type') : 'model';

        if ($text('model') !== '' && ($model === '' || !$this->isModel(JPATH_ROOT . '/' . $model))) {
            $app->enqueueMessage(Text::sprintf('PLG_MEDIATYPE_VIEWER3D_ERROR_PATH', htmlspecialchars($text('model'), ENT_QUOTES, 'UTF-8')), 'warning');
            $model = '';
        }

        if (\is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $new   = $this->upload($file, $data);
            $model = $new ?: $model;
        } elseif ($app->getInput()->getCmd('task') === 'save2copy' && $model !== '' && $this->isOwn($model)) {
            // A copy has its own file: the original can be deleted
            $new   = $this->path($data);
            $model = File::copy(JPATH_ROOT . '/' . $model, JPATH_ROOT . '/' . $new) ? $new : '';
        }

        if ($type === 'spin' && $image !== '' && \count(ViewerHelper::frames($image)[0]) < 2) {
            $app->enqueueMessage(Text::_('PLG_MEDIATYPE_VIEWER3D_ERROR_FRAMES'), 'warning');
        }

        $this->__save($data, [
            'type'  => $type,
            'model' => $model,
            'image' => $image,
            'title' => strip_tags($text('title')),
            'view'  => ViewerHelper::view($type, $text('view')),
        ]);

        if ($old !== $model) {
            $this->remove($old, (int) $data->id);
        }

        return true;
    }

    /**
     * Deletes the uploaded model with its article.
     */
    public function delete(&$article)
    {
        if (\is_object($article) && !empty($article->media) && \is_string($article->media)) {
            $media = (new Registry($article->media))->get($this->getName());
            $this->remove(ViewerHelper::model($media->model ?? ''), (int) $article->id);
        }
    }

    /**
     * @return  string  The path of the stored file, or an empty string and a message
     */
    private function upload(array $file, $data): string
    {
        $error = '';

        if (\in_array((int) $file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $error = 'SIZE';
        } elseif ($file['error'] || !is_uploaded_file($file['tmp_name'])) {
            $error = 'UPLOAD';
        } elseif (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'glb' || !$this->isModel($file['tmp_name'])) {
            $error = 'TYPE';
        } else {
            $path = $this->path($data);

            // The binary format can hold any bytes, so the check for scripts in the text of a file does not fit
            try {
                File::upload($file['tmp_name'], JPATH_ROOT . '/' . $path, false, true);

                return $path;
            } catch (\RuntimeException $exception) {
                $error = 'UPLOAD';
            }
        }

        Factory::getApplication()->enqueueMessage(Text::_('PLG_MEDIATYPE_VIEWER3D_ERROR_' . $error), 'warning');

        return '';
    }

    /**
     * A new name for the model of an article. The id tells later whose file it is.
     */
    private function path($data): string
    {
        if (!is_dir(JPATH_ROOT . '/' . self::FOLDER)) {
            Folder::create(JPATH_ROOT . '/' . self::FOLDER);
        }

        $alias = substr(OutputFilter::stringURLSafe((string) ($data->alias ?? '')), 0, 60);
        $alias = preg_replace('/[^A-Za-z0-9\-]/', '', $alias) ?: 'model';

        return self::FOLDER . '/' . $alias . '-' . (int) $data->id . '-' . bin2hex(random_bytes(4)) . '.glb';
    }

    private function isOwn(string $path, int $id = 0): bool
    {
        return (bool) preg_match('#^' . preg_quote(self::FOLDER, '#') . '/[A-Za-z0-9\-]+-' . ($id ?: '\d+') . '-[0-9a-f]{8}\.glb$#', $path);
    }

    /**
     * Deletes a file that was uploaded for this article. Files chosen by their path stay.
     */
    private function remove(string $path, int $id): void
    {
        if ($id && $this->isOwn($path, $id) && is_file(JPATH_ROOT . '/' . $path)) {
            File::delete(JPATH_ROOT . '/' . $path);
        }
    }

    /**
     * Binary glTF, version 2: the header has the length of the file.
     */
    private function isModel(string $file): bool
    {
        $header = (string) @file_get_contents($file, false, null, 0, 12);

        if (\strlen($header) !== 12) {
            return false;
        }

        $values = unpack('a4magic/Vversion/Vlength', $header);

        return $values['magic'] === 'glTF' && $values['version'] === 2 && $values['length'] <= filesize($file);
    }
}
