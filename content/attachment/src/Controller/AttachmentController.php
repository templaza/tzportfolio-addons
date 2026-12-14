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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnController;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Helper\AttachmentHelper;

defined('_JEXEC') or die;

/**
 * Sends the file of an attachment to a visitor who may read its article.
 */
class AttachmentController extends AddOnController
{
    public function download(){
        $app    = Factory::getApplication();

        AddonHelper::loadLanguage('attachment', 'content');

        // Old links carry "<id>_<hash>": the number in front is the id
        $id     = (int) $this -> input -> getString('addon_data_id', '');
        $item   = AttachmentHelper::item($id);
        $file   = '';

        if($item && AttachmentHelper::canRead($item -> content_id)){
            $file   = AttachmentHelper::file($item -> value -> file_name,
                AttachmentHelper::folder(AttachmentHelper::params() -> get('attachment_folder', '')));
        }

        if($file === ''){
            throw new \Exception(Text::_('PLG_CONTENT_ATTACHMENT_NOT_FOUND'), 404);
        }

        AttachmentHelper::hit($id);

        while(ob_get_level()){
            ob_end_clean();
        }

        $name   = $item -> value -> file_name;

        $app -> clearHeaders();
        $app -> setHeader('Content-Type', AttachmentHelper::mime($name), true);
        $app -> setHeader('Content-Disposition', 'attachment; filename="' . $name . '"', true);
        $app -> setHeader('Content-Length', (string) filesize($file), true);
        $app -> setHeader('X-Content-Type-Options', 'nosniff', true);
        $app -> setHeader('Cache-Control', 'private, no-store', true);
        $app -> sendHeaders();

        readfile($file);

        $app -> close();
    }
}
