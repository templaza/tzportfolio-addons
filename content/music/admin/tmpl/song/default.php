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
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\MusicHelper;

HTMLHelper::_('behavior.formvalidator');

$item   = $this -> item;
$params = MusicHelper::params();
$max    = MusicHelper::maxBytes($params -> get('file_size', 10));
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
                <?php echo $this -> form -> renderField('alias'); ?>
                <?php echo $this -> form -> renderField('file'); ?>
                <div class="control-group">
                    <div class="control-label"></div>
                    <div class="controls">
                        <div class="form-text">
                            <?php echo $esc(Text::sprintf('PLG_CONTENT_MUSIC_FILE_RULES',
                                implode(', ', MusicHelper::types($params -> get('file_type', ''))),
                                $max ? round($max / 1048576, 1) . ' MB' : Text::_('JNONE'))); ?>
                        </div>
                        <?php if($item -> file_names){ ?>
                        <table class="table table-sm mt-3 mb-0">
                            <thead>
                                <tr>
                                    <th scope="col"><?php echo Text::_('PLG_CONTENT_MUSIC_CURRENT_FILES'); ?></th>
                                    <th scope="col"><?php echo Text::_('PLG_CONTENT_MUSIC_FILE_TYPE'); ?></th>
                                    <th scope="col" class="text-center"><?php echo Text::_('JTOOLBAR_REMOVE'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($item -> file_names as $i => $path){
                                    $missing    = !is_file(JPATH_ROOT . '/' . $path); ?>
                                <tr>
                                    <td>
                                        <span class="icon-file" aria-hidden="true"></span>
                                        <?php if($missing){
                                            echo $esc($path); ?>
                                            <span class="badge bg-danger"><?php echo Text::_('PLG_CONTENT_MUSIC_FILE_DOES_NOT_EXIST'); ?></span>
                                        <?php }else{ ?>
                                            <a href="<?php echo $esc(Uri::root(true) . '/' . $path); ?>" target="_blank" rel="noopener"><?php echo $esc($path); ?></a>
                                        <?php } ?>
                                    </td>
                                    <td><?php echo $esc(MusicHelper::mime($path)); ?></td>
                                    <td class="text-center">
                                        <input type="checkbox" class="form-check-input" name="jform[remove][]" id="jform_remove_<?php echo (int) $i; ?>"
                                               value="<?php echo $esc($path); ?>"
                                               aria-label="<?php echo $esc(Text::sprintf('PLG_CONTENT_MUSIC_REMOVE_FILE', basename($path))); ?>">
                                    </td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                        <?php } ?>
                    </div>
                </div>
                <?php echo $this -> form -> renderField('lyrics'); ?>
                <?php echo $this -> form -> renderField('description'); ?>
            </div>
            <div class="col-lg-4">
                <?php echo $this -> form -> renderField('published'); ?>
                <?php echo $this -> form -> renderField('contentid'); ?>
                <?php echo $this -> form -> renderField('thumbnail'); ?>
                <?php echo $this -> form -> renderField('id'); ?>
            </div>
        </div>

        <input type="hidden" name="task" value="" />
        <input type="hidden" name="jform[element]" value="song" />
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
