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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\ImageHelper;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;

class GalleryModel extends AddOnModel
{
    public $typeAlias      = 'com_tz_portfolio.content.client_proofing.gallery';

    protected $plugin_type = 'content';

    protected $addon_name  = 'client_proofing';

    public function getItem($pk = null)
    {
        $gallery = GalleryHelper::load((int) ($pk ?: $this->getState($this->getName() . '.id')));

        if (!$gallery) {
            $gallery     = SafeContent::data(['watermark' => 1]);
            $gallery->id = 0;
        }

        return $gallery;
    }

    private const STATE    = 'com_tz_portfolio.client_proofing.data';

    protected function loadFormData()
    {
        $app  = Factory::getApplication();
        $item = $this->getItem();
        $data = $app->getUserState(self::STATE);

        // What was typed before a save that failed
        if (is_array($data) && (int) ($data['id'] ?? 0) === $item->id) {
            $app->setUserState(self::STATE, null);

            return array_diff_key($data, ['password' => 0]) + (array) $item;
        }

        return $item;
    }

    /**
     * Stops the save with a message, and keeps what was typed for the form.
     */
    private function refuse(string $message, int $id, array $data): bool
    {
        Factory::getApplication()->setUserState(self::STATE, array_diff_key($data, ['password' => 0]) + ['id' => $id]);
        $this->setError($message);

        return false;
    }

    /**
     * The options come from the form. The photos and the selection stay as they are.
     *
     * @param   array  $item  The row: id, extension_id, element, value
     * @param   array  $data  The posted form
     *
     * @return  array|false
     */
    public function prepareSaveData(array $item, array $data)
    {
        $gallery = $this->getItem((int) $item['id']);
        $value   = (array) $gallery;

        foreach (['title', 'client', 'email', 'message', 'status', 'limit', 'expires', 'protected', 'watermark', 'watermark_text'] as $key) {
            $value[$key] = $data[$key] ?? $value[$key];
        }

        if (SafeContent::line($value['title'], 160) === '') {
            return $this->refuse(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_TITLE'), $gallery->id, $data);
        }

        $password = is_string($data['password'] ?? null) ? $data['password'] : '';

        if ($password !== '') {
            $value['hash']  = password_hash($password, PASSWORD_DEFAULT);
            $value['fails'] = $value['locked'] = 0;
        }

        if (!empty($value['protected']) && $value['hash'] === '') {
            return $this->refuse(Text::_('PLG_CONTENT_CLIENT_PROOFING_ERROR_NO_PASSWORD'), $gallery->id, $data);
        }

        if ($value['key'] === '' || !empty($data['new_link'])) {
            $value['key'] = bin2hex(random_bytes(16));
        }

        $value['folder'] = $value['folder'] ?: bin2hex(random_bytes(16));

        return [
            'id'           => $gallery->id,
            'extension_id' => $item['extension_id'],
            'element'      => GalleryHelper::ELEMENT,
            'published'    => 1,
            'value'        => GalleryHelper::encode($value),
        ];
    }

    /**
     * The data controller has already stored the row. Stay on the page: the next step is to add photos
     * or to copy the link.
     */
    public function save($data)
    {
        $app = Factory::getApplication();
        $app->enqueueMessage(Text::_('JLIB_APPLICATION_SAVE_SUCCESS'));
        $app->getInput()->set('return', base64_encode('index.php?option=com_tz_portfolio&view=addon_datas&addon_id='
            . (int) GalleryHelper::addon()->id . '&addon_view=gallery&layout=edit&return=galleries&id=' . (int) $data['id']));

        return true;
    }

    /**
     * The previews go away with the gallery.
     */
    public function beforeDeleteData($table)
    {
        ImageHelper::clear(SafeContent::data($table->value));
    }
}
