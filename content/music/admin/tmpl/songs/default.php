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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\MusicHelper;

$addon_id   = (int) $this -> state -> get('songs.addon_id');
$esc        = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
};
?>
<form action="<?php echo Route::_('index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . $addon_id . '&addon_view=song&addon_return=songs'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container">
        <?php if(empty($this -> items)){ ?>
            <div class="alert alert-info">
                <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
            </div>
        <?php }else{ ?>
            <table class="table table-striped" id="songList">
                <thead>
                    <tr>
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col" class="w-5 text-center"><?php echo Text::_('JSTATUS'); ?></th>
                        <th scope="col"><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                        <th scope="col"><?php echo Text::_('PLG_CONTENT_MUSIC_FILES_LABEL'); ?></th>
                        <th scope="col"><?php echo Text::_('PLG_CONTENT_MUSIC_ALBUM'); ?></th>
                        <th scope="col" class="w-5"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($this -> items as $i => $item){
                        $value  = $item -> value; ?>
                        <tr class="row<?php echo $i % 2; ?>">
                            <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $item -> id); ?></td>
                            <td class="text-center">
                                <span class="icon-<?php echo (int) $item -> published === 1 ? 'publish' : 'unpublish'; ?>" aria-hidden="true"></span>
                                <span class="visually-hidden"><?php echo Text::_((int) $item -> published === 1 ? 'JPUBLISHED' : 'JUNPUBLISHED'); ?></span>
                            </td>
                            <th scope="row">
                                <a href="<?php echo Route::_('index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . $addon_id . '&addon_view=song&layout=edit&return=songs&id=' . (int) $item -> id); ?>"><?php
                                    echo $esc($value -> title !== '' ? $value -> title : '#' . (int) $item -> id); ?></a>
                                <div class="small text-muted"><?php echo $esc(Text::sprintf('JGLOBAL_LIST_ALIAS', $value -> alias)); ?></div>
                            </th>
                            <td>
                                <?php if(!$value -> file_names){ ?>
                                    <span class="badge bg-danger"><?php echo Text::_('PLG_CONTENT_MUSIC_NO_FILE'); ?></span>
                                <?php }
                                foreach($value -> file_names as $path){
                                    $missing    = !is_file(JPATH_ROOT . '/' . $path); ?>
                                    <span class="badge <?php echo $missing ? 'bg-danger' : 'bg-secondary'; ?>"<?php
                                        echo ' title="' . $esc($missing ? Text::sprintf('PLG_CONTENT_MUSIC_FILE_MISSING', $path) : $path) . '"'; ?>><?php
                                        echo $esc(MusicHelper::extension($path)); ?></span>
                                <?php } ?>
                            </td>
                            <td><?php echo $item -> albums ? $esc(implode(', ', $item -> albums))
                                    : '<span class="text-muted">' . Text::_('JNONE') . '</span>'; ?></td>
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
