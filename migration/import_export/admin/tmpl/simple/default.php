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

if (!$this->found) {
    echo '<div class="alert alert-info">' . Text::_('PLG_MIGRATION_IMPORT_EXPORT_SIMPLE_NONE') . '</div>';

    return;
}

$strings = [];

foreach (['CREATED', 'UPDATED', 'SKIPPED', 'FAILED', 'RUNNING', 'DONE', 'STOPPED', 'FOUND', 'UNKNOWN', 'ERROR_REQUEST'] as $name) {
    $strings[$name] = Text::_('PLG_MIGRATION_IMPORT_EXPORT_JS_' . $name);
}

Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript('tzportfolio.migration.import_export',
    TZ_PortfolioUri::root() . '/add-ons/migration/import_export/admin/js/import.js', ['version' => 'auto'], ['defer' => true]);
?>
<form action="<?php echo Route::_($this->action, false); ?>" method="post" class="main-card p-4" enctype="multipart/form-data"
      data-tz-import="simple" data-strings="<?php echo $this->escape(json_encode($strings, JSON_UNESCAPED_UNICODE)); ?>">
    <h2 class="h3"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_SIMPLE'); ?></h2>
    <p><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_SIMPLE_DESC'); ?></p>
    <p class="fw-bold"><?php echo Text::plural('PLG_MIGRATION_IMPORT_EXPORT_N_ITEMS', $this->total); ?></p>
        <div class="control-group">
            <div class="control-label"><label for="tz-client"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_CLIENT_LABEL'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-client" name="jform[client]">
                    <option value="0"><?php echo Text::_('JNONE'); ?></option>
                    <?php foreach ($this->fields as $field) { ?>
                    <option value="<?php echo (int) $field->id; ?>"><?php echo $this->escape($field->title); ?></option>
                    <?php } ?>
                </select>
                <div class="form-text" id="tz-client-desc"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_TARGET_DESC'); ?></div>
            </div>
        </div>
        <div class="control-group">
            <div class="control-label"><label for="tz-website"><?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_WEBSITE_LABEL'); ?></label></div>
            <div class="controls">
                <select class="form-select" id="tz-website" name="jform[website]">
                    <option value="0"><?php echo Text::_('JNONE'); ?></option>
                    <?php foreach ($this->fields as $field) { ?>
                    <option value="<?php echo (int) $field->id; ?>"><?php echo $this->escape($field->title); ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>
    <button type="submit" class="btn btn-primary" data-total="<?php echo $this->total; ?>"<?php echo $this->total ? '' : ' disabled'; ?>><span class="icon-upload" aria-hidden="true"></span> <?php echo Text::_('PLG_MIGRATION_IMPORT_EXPORT_IMPORT_BUTTON'); ?></button>
    <div class="mt-4" data-progress hidden>
        <div class="progress mb-3" role="progressbar" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar"></div></div>
        <p role="status" data-summary class="fw-bold"></p>
        <ul data-log class="small list-unstyled mb-0" style="max-height: 24rem; overflow: auto;" tabindex="0"></ul>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
