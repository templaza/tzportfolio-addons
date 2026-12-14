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

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$addonId    = (int) $this -> addonId;
$base       = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . $addonId;
$esc        = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
};
$options    = static function($rows) use ($esc){
    $html   = '';

    foreach($rows as $row){
        $html  .= '<option value="' . (int) $row -> id . '">'
            . str_repeat('- ', max(0, (int) ($row -> level ?? 1) - 1)) . $esc($row -> title ?? $row -> name ?? '') . '</option>';
    }

    return $html;
};
$asset      = Uri::root() . 'components/com_tz_portfolio/add-ons/migration/jcontent/admin';
$texts      = array(
    'start'     => Text::_('PLG_MIGRATION_JCONTENT_MIGRATE_NOW'),
    'running'   => Text::_('PLG_MIGRATION_JCONTENT_MIGRATING'),
    'finished'  => Text::_('PLG_MIGRATION_JCONTENT_FINISHED'),
    'stopped'   => Text::_('PLG_MIGRATION_JCONTENT_STOPPED'),
    'error'     => Text::_('JERROR_AN_ERROR_HAS_OCCURRED'),
    'articles'  => Text::_('PLG_MIGRATION_JCONTENT_MIGRATED_ARTICLE'),
    'categories'=> Text::_('PLG_MIGRATION_JCONTENT_MIGRATED_CATEGORY'),
    'tags'      => Text::_('PLG_MIGRATION_JCONTENT_MIGRATED_TAG'),
    'failed'    => Text::_('PLG_MIGRATION_JCONTENT_FAILED'),
    'remaining' => Text::_('PLG_MIGRATION_JCONTENT_REMAINING'),
);

Factory::getApplication() -> getDocument() -> getWebAssetManager()
    -> registerAndUseStyle('tzportfolio.migration.jcontent', $asset . '/css/style.css', array('version' => 'auto'))
    -> registerAndUseScript('tzportfolio.migration.jcontent', $asset . '/js/migrate.js', array('version' => 'auto'), array('defer' => true));
?>
<form action="<?php echo Route::_($base . '&addon_view=migrate'); ?>" method="post" name="adminForm" id="adminForm"
      class="tz-jcontent" data-tz-jcontent-migrate="<?php echo $esc(json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)); ?>">
    <div id="j-main-container">
        <h2><?php echo Text::_('PLG_MIGRATION_JCONTENT_HEADING_CONTENT'); ?></h2>
        <p class="text-muted"><?php echo Text::_('PLG_MIGRATION_JCONTENT_HEADING_CONTENT_DESC'); ?></p>

        <div class="row">
            <div class="col-lg-6">
                <fieldset class="options-form">
                    <legend><?php echo Text::_('PLG_MIGRATION_JCONTENT_HEADING_BEFORE_MIGRATE'); ?></legend>
                    <p class="text-muted"><?php echo Text::_('PLG_MIGRATION_JCONTENT_HEADING_BEFORE_MIGRATE_DESC'); ?></p>

                    <div class="control-group">
                        <div class="control-label"><label for="jform_category"><?php echo Text::_('PLG_MIGRATION_JCONTENT_JOOMLA_CATEGORY'); ?></label></div>
                        <div class="controls">
                            <select name="jform[category]" id="jform_category" class="form-select" aria-describedby="jform_category-desc">
                                <option value=""><?php echo Text::_('PLG_MIGRATION_JCONTENT_ALL_CATEGORIES'); ?></option>
                                <?php echo $options($this -> joomlaCategories); ?>
                            </select>
                            <div id="jform_category-desc" class="form-text"><?php echo Text::_('PLG_MIGRATION_JCONTENT_JOOMLA_CATEGORY_DESC'); ?></div>
                        </div>
                    </div>
                    <div class="control-group">
                        <div class="control-label"><label for="jform_author"><?php echo Text::_('JAUTHOR'); ?></label></div>
                        <div class="controls">
                            <select name="jform[author]" id="jform_author" class="form-select" aria-describedby="jform_author-desc">
                                <option value=""><?php echo Text::_('PLG_MIGRATION_JCONTENT_ALL_AUTHORS'); ?></option>
                                <?php echo $options($this -> authors); ?>
                            </select>
                            <div id="jform_author-desc" class="form-text"><?php echo Text::_('PLG_MIGRATION_JCONTENT_AUTHOR_DESC'); ?></div>
                        </div>
                    </div>
                    <div class="control-group">
                        <div class="control-label"><label for="jform_state"><?php echo Text::_('PLG_MIGRATION_JCONTENT_JOOMLA_STATUS'); ?></label></div>
                        <div class="controls">
                            <select name="jform[state]" id="jform_state" class="form-select" aria-describedby="jform_state-desc">
                                <option value=""><?php echo Text::_('PLG_MIGRATION_JCONTENT_ALL_STATES'); ?></option>
                                <option value="1"><?php echo Text::_('JPUBLISHED'); ?></option>
                                <option value="0"><?php echo Text::_('JUNPUBLISHED'); ?></option>
                                <option value="2"><?php echo Text::_('JARCHIVED'); ?></option>
                                <option value="-2"><?php echo Text::_('JTRASHED'); ?></option>
                            </select>
                            <div id="jform_state-desc" class="form-text"><?php echo Text::_('PLG_MIGRATION_JCONTENT_JOOMLA_STATUS_DESC'); ?></div>
                        </div>
                    </div>
                    <div class="control-group">
                        <div class="control-label"><label for="jform_target"><?php echo Text::_('PLG_MIGRATION_JCONTENT_MY_CATEGORY'); ?></label></div>
                        <div class="controls">
                            <select name="jform[target]" id="jform_target" class="form-select" aria-describedby="jform_target-desc">
                                <option value=""><?php echo Text::_('PLG_MIGRATION_JCONTENT_SAME_CATEGORIES'); ?></option>
                                <?php echo $options($this -> categories); ?>
                            </select>
                            <div id="jform_target-desc" class="form-text"><?php echo Text::_('PLG_MIGRATION_JCONTENT_MY_CATEGORY_DESC'); ?></div>
                        </div>
                    </div>

                    <p><?php echo Text::plural('PLG_MIGRATION_JCONTENT_N_TO_MIGRATE', (int) $this -> total); ?></p>

                    <button type="button" class="btn btn-primary" data-tz-jcontent-start>
                        <span class="icon-upload" aria-hidden="true"></span>
                        <span data-tz-jcontent-button><?php echo Text::_('PLG_MIGRATION_JCONTENT_MIGRATE_NOW'); ?></span>
                    </button>
                    <a class="btn btn-secondary" href="<?php echo Route::_($base . '&addon_view=dashboard'); ?>"><?php
                        echo Text::_('PLG_MIGRATION_JCONTENT_DASHBOARD'); ?></a>
                </fieldset>
            </div>
            <div class="col-lg-6">
                <fieldset class="options-form">
                    <legend><?php echo Text::_('PLG_MIGRATION_JCONTENT_HEADING_PROGRESS'); ?></legend>
                    <p class="text-muted"><?php echo Text::_('PLG_MIGRATION_JCONTENT_HEADING_PROGRESS_DESC'); ?></p>
                    <div class="tz-jcontent__summary" data-tz-jcontent-summary role="status" aria-live="polite"><?php
                        echo Text::_('PLG_MIGRATION_JCONTENT_NO_PROGRESS'); ?></div>
                    <div class="tz-jcontent__log" data-tz-jcontent-log tabindex="0" aria-label="<?php
                        echo $esc(Text::_('PLG_MIGRATION_JCONTENT_HEADING_PROGRESS')); ?>"></div>
                </fieldset>
            </div>
        </div>

        <input type="hidden" name="task" value="">
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
