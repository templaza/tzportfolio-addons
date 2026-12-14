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

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Helper\AttachmentHelper;

HTMLHelper::_('behavior.formvalidator');

$item   = $this -> item;
$params = AttachmentHelper::params();
$max    = AttachmentHelper::maxBytes($params -> get('file_size', 10));
$esc    = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
};
?>
<form action="<?php echo Route::_($this -> action); ?>" method="post" name="adminForm" id="adminForm"
      enctype="multipart/form-data" class="form-validate">
    <div class="main-card p-3">
        <div class="row">
            <div class="col-lg-8">
                <?php echo $this -> form -> renderField('title'); ?>
                <?php echo $this -> form -> renderField('title_attrib'); ?>
                <?php echo $this -> form -> renderField('file'); ?>
                <div class="control-group">
                    <div class="control-label"></div>
                    <div class="controls">
                        <div class="form-text">
                            <?php echo $esc(Text::sprintf('PLG_CONTENT_ATTACHMENT_FILE_RULES',
                                implode(', ', AttachmentHelper::types($params -> get('file_type', ''))),
                                $max ? AttachmentHelper::size($max / 1024) : Text::_('JNONE'))); ?>
                        </div>
                        <?php if($item -> file_name !== ''){ ?>
                        <table class="table table-sm mt-3 mb-0">
                            <thead>
                                <tr>
                                    <th scope="col"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_CURRENT_FILE'); ?></th>
                                    <th scope="col"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_FILE_TYPE'); ?></th>
                                    <th scope="col" class="text-end"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_FILE_SIZE_KB'); ?></th>
                                    <th scope="col" class="text-center"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_DOWNLOADS'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><span class="icon-file" aria-hidden="true"></span> <?php echo $esc($item -> file_name); ?></td>
                                    <td><?php echo $esc($item -> file_type); ?></td>
                                    <td class="text-end"><?php echo $esc($item -> file_size); ?></td>
                                    <td class="text-center"><?php echo (int) $item -> hits; ?></td>
                                </tr>
                            </tbody>
                        </table>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <?php echo $this -> form -> renderField('published'); ?>
                <?php echo $this -> form -> renderField('content_id'); ?>
                <?php echo $this -> form -> renderField('id'); ?>
            </div>
        </div>
        <input type="hidden" name="task" value="" />
        <input type="hidden" name="jform[element]" value="attachment" />
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
