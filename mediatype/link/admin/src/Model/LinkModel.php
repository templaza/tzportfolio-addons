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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Link\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnAdminModel;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Link\Site\Helper\LinkHelper;

class LinkModel extends AddOnAdminModel
{
    // Saves the link with the media of the article
    public function save($data)
    {
        $form   = Factory::getApplication() -> getInput() -> get('jform', array(), 'array');
        $link   = isset($form['media'][$this -> getName()]) && is_array($form['media'][$this -> getName()])
            ? $form['media'][$this -> getName()] : array();

        $rawUrl = is_scalar($link['url'] ?? '') ? trim((string) $link['url']) : '';
        $url    = LinkHelper::cleanUrl($rawUrl);

        if($rawUrl !== '' && $url === ''){
            // For example javascript: or a URL with spaces: it is not stored
            Factory::getApplication() -> enqueueMessage(Text::_('PLG_MEDIATYPE_LINK_URL_INVALID'), 'warning');
        }

        $this -> __save($data, array(
            'title'     => trim(strip_tags(is_scalar($link['title'] ?? '') ? (string) $link['title'] : '')),
            'url'       => $url,
            'follow'    => LinkHelper::cleanFollow($link['follow'] ?? 'follow'),
            'target'    => LinkHelper::cleanTarget($link['target'] ?? '_blank'),
        ));
    }
}
