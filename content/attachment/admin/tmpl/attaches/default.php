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

$addon_id   = (int) $this -> state -> get('attaches.addon_id');
$folder     = AttachmentHelper::folder(AttachmentHelper::params() -> get('attachment_folder', ''));
$esc        = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
};
?>
<form action="<?php echo Route::_('index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . $addon_id . '&addon_view=attach&addon_return=attaches'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container">
        <?php if(empty($this -> items)){ ?>
            <div class="alert alert-info">
                <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
            </div>
        <?php }else{ ?>
            <table class="table table-striped" id="attachmentList">
                <thead>
                    <tr>
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col" class="w-5 text-center"><?php echo Text::_('JSTATUS'); ?></th>
                        <th scope="col"><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                        <th scope="col"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_FILE_NAME'); ?></th>
                        <th scope="col"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_ARTICLE_LABEL'); ?></th>
                        <th scope="col" class="w-10 text-end"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_FILE_SIZE_KB'); ?></th>
                        <th scope="col" class="w-10 text-center"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_DOWNLOADS'); ?></th>
                        <th scope="col" class="w-5"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($this -> items as $i => $item){
                        $value      = $item -> value;
                        $missing    = AttachmentHelper::file($value -> file_name, $folder) === ''; ?>
                        <tr class="row<?php echo $i % 2; ?>">
                            <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $item -> id); ?></td>
                            <td class="text-center">
                                <span class="icon-<?php echo (int) $item -> published === 1 ? 'publish' : 'unpublish'; ?>" aria-hidden="true"></span>
                                <span class="visually-hidden"><?php echo Text::_((int) $item -> published === 1 ? 'JPUBLISHED' : 'JUNPUBLISHED'); ?></span>
                            </td>
                            <th scope="row">
                                <a href="<?php echo Route::_('index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . $addon_id . '&addon_view=attach&layout=edit&return=attaches&id=' . (int) $item -> id); ?>"><?php
                                    echo $esc($value -> title !== '' ? $value -> title : $value -> file_name); ?></a>
                            </th>
                            <td>
                                <?php echo $esc($value -> file_name); ?>
                                <?php if($missing){ ?>
                                    <span class="badge bg-danger"><?php echo Text::_('PLG_CONTENT_ATTACHMENT_FILE_DOES_NOT_EXIST'); ?></span>
                                <?php } ?>
                            </td>
                            <td><?php echo $item -> content_title !== '' ? $esc($item -> content_title)
                                    : '<span class="text-muted">' . Text::_('JNONE') . '</span>'; ?></td>
                            <td class="text-end"><?php echo $esc($value -> file_size); ?></td>
                            <td class="text-center"><?php echo (int) $value -> hits; ?></td>
                            <td><?php echo (int) $item -> id; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
            <?php echo $this -> pagination -> getListFooter(); ?>
        <?php } ?>
        <input type="hidden" name="task" value="" />
        <input type="hidden" name="boxchecked" value="0" />
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
