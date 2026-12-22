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

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
?>
<form action="<?php echo Route::_($this->action . '&addon_task=transfer.export'); ?>" method="post" class="main-card p-4">
    <h2 class="h3"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_EXPORT'); ?></h2>
    <p><?php echo Text::plural('PLG_MIGRATION_IMPORT_EXPORT_N_ARTICLES', $this->total); ?></p>
        <div class="control-group">
            <div class="control-label"><label for="tz-category"><?php echo Text::_('JCATEGORY'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-category" name="jform[category]">
                    <option value=""><?php echo Text::_('JOPTION_ALL_CATEGORIES'); ?></option>
                    <?php foreach ($this->categories as $category) { ?>
                    <option value="<?php echo (int) $category->id; ?>"><?php echo str_repeat('– ', max(0, $category->level - 1)), $this->escape($category->title); ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>
        <div class="control-group">
            <div class="control-label"><label for="tz-state"><?php echo Text::_('JSTATUS'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-state" name="jform[state]">
                    <option value=""><?php echo Text::_('JALL'); ?></option>
                    <option value="published"><?php echo Text::_('JPUBLISHED'); ?></option>
                    <option value="unpublished"><?php echo Text::_('JUNPUBLISHED'); ?></option>
                    <option value="archived"><?php echo Text::_('JARCHIVED'); ?></option>
                </select>
            </div>
        </div>
        <div class="control-group">
            <div class="control-label"><label for="tz-links"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_LINKS_LABEL'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-links" name="jform[links]" aria-describedby="tz-links-desc">
                    <option value=""><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_LINKS_PATH'); ?></option>
                    <option value="1"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_LINKS_FULL'); ?></option>
                </select>
                <div class="form-text" id="tz-links-desc"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_LINKS_DESC'); ?></div>
            </div>
        </div>
    <button type="submit" class="btn btn-primary"><span class="icon-download" aria-hidden="true"></span> <?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_EXPORT_BUTTON'); ?></button>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
