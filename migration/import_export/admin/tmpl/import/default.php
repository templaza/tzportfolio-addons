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

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

$strings = [];

foreach (['CREATED', 'UPDATED', 'SKIPPED', 'FAILED', 'RUNNING', 'DONE', 'STOPPED', 'FOUND', 'UNKNOWN', 'ERROR_REQUEST'] as $name) {
    $strings[$name] = Text::_('PLG_MIGRATION_IMPORT_EXPORT_JS_' . $name);
}

Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript('tzportfolio.migration.import_export',
    TZ_PortfolioUri::root() . '/add-ons/migration/import_export/admin/js/import.js', ['version' => 'auto'], ['defer' => true]);
?>
<form action="<?php echo Route::_($this->action, false); ?>" method="post" class="main-card p-4" enctype="multipart/form-data"
      data-tz-import="csv" data-strings="<?php echo $this->escape(json_encode($strings, JSON_UNESCAPED_UNICODE)); ?>">
    <h2 class="h3"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_IMPORT'); ?></h2>
    <p><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_IMPORT_DESC'); ?></p>
        <div class="control-group">
            <div class="control-label"><label for="tz-file"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_FILE_LABEL'); ?></label></div>
            <div class="controls">
                <input type="file" class="form-control" id="tz-file" name="file" accept=".csv,text/csv" required aria-describedby="tz-file-desc">
                <div class="form-text" id="tz-file-desc"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_FILE_DESC'); ?></div>
            </div>
        </div>
    <div data-found class="alert alert-info" role="status" hidden></div>
        <div class="control-group">
            <div class="control-label"><label for="tz-existing"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_EXISTING_LABEL'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-existing" name="jform[existing]">
                    <option value="skip"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_EXISTING_SKIP'); ?></option>
                    <option value="update"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_EXISTING_UPDATE'); ?></option>
                    <option value="create"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_EXISTING_CREATE'); ?></option>
                </select>
            </div>
        </div>
        <div class="control-group">
            <div class="control-label"><label for="tz-match"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_MATCH_LABEL'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-match" name="jform[match]" aria-describedby="tz-match-desc">
                    <option value="alias"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_MATCH_ALIAS'); ?></option>
                    <option value="id"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_MATCH_ID'); ?></option>
                </select>
                <div class="form-text" id="tz-match-desc"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_MATCH_DESC'); ?></div>
            </div>
        </div>
        <div class="control-group">
            <div class="control-label"><label for="tz-category"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_CATEGORY_LABEL'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-category" name="jform[category]">
                    <?php foreach ($this->categories as $category) { ?>
                    <option value="<?php echo (int) $category->id; ?>"><?php echo str_repeat('– ', max(0, $category->level - 1)), $this->escape($category->title); ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>
        <div class="control-group">
            <div class="control-label"><label for="tz-state"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_STATE_LABEL'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-state" name="jform[state]">
                    <option value="unpublished"><?php echo Text::_('JUNPUBLISHED'); ?></option>
                    <option value="published"><?php echo Text::_('JPUBLISHED'); ?></option>
                </select>
            </div>
        </div>
    <button type="submit" class="btn btn-primary" disabled><span class="icon-upload" aria-hidden="true"></span> <?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_IMPORT_BUTTON'); ?></button>
    <div class="mt-4" data-progress hidden>
        <div class="progress mb-3" role="progressbar" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar"></div></div>
        <p role="status" data-summary class="fw-bold"></p>
        <ul data-log class="small list-unstyled mb-0" style="max-height: 24rem; overflow: auto;" tabindex="0"></ul>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
