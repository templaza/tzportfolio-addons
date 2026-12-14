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

$addonId    = (int) $this -> state -> get('dashboard.addon_id');
$type       = (string) $this -> state -> get('filter.type');
$base       = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . $addonId;
$esc        = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
};
$types      = array(
    'article'   => 'PLG_MIGRATION_JCONTENT_ARTICLE',
    'category'  => 'JCATEGORY',
    'tag'       => 'PLG_MIGRATION_JCONTENT_TAG',
);
// Where an item of TZ Portfolio is edited
$edit       = array(
    'article'   => 'index.php?option=com_tz_portfolio&task=article.edit&id=',
    'category'  => 'index.php?option=com_tz_portfolio&task=category.edit&id=',
    'tag'       => 'index.php?option=com_tz_portfolio&task=tag.edit&id=',
);
$asset      = Uri::root() . 'components/com_tz_portfolio/add-ons/migration/jcontent/admin';

Factory::getApplication() -> getDocument() -> getWebAssetManager()
    -> registerAndUseStyle('tzportfolio.migration.jcontent', $asset . '/css/style.css', array('version' => 'auto'))
    -> registerAndUseScript('tzportfolio.migration.jcontent', $asset . '/js/migrate.js', array('version' => 'auto'), array('defer' => true));
?>
<form action="<?php echo Route::_($base . '&addon_view=dashboard'); ?>" method="post" name="adminForm" id="adminForm"
      class="tz-jcontent" data-tz-jcontent-history
      data-confirm="<?php echo $esc(Text::_('PLG_MIGRATION_JCONTENT_PURGE_MESSAGE')); ?>"
      data-select="<?php echo $esc(Text::_('JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST')); ?>">
    <div id="j-main-container">
        <div class="tz-jcontent__stats">
            <?php foreach($this -> statistics as $name => $numbers){ ?>
                <div class="tz-jcontent__stat card">
                    <div class="card-body">
                        <div class="tz-jcontent__number"><?php echo (int) $numbers['migrated']; ?><small> / <?php echo (int) $numbers['total']; ?></small></div>
                        <div class="tz-jcontent__label"><?php echo Text::_('PLG_MIGRATION_JCONTENT_MIGRATED_' . strtoupper($name)); ?></div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <div class="tz-jcontent__bar">
            <a class="btn btn-primary" href="<?php echo Route::_($base . '&addon_view=migrate'); ?>">
                <span class="icon-upload" aria-hidden="true"></span> <?php echo Text::_('PLG_MIGRATION_JCONTENT_MIGRATE'); ?>
            </a>
            <label class="visually-hidden" for="filter_type"><?php echo Text::_('PLG_MIGRATION_JCONTENT_TYPE'); ?></label>
            <select name="filter_type" id="filter_type" class="form-select tz-jcontent__filter" data-tz-jcontent-submit>
                <option value=""><?php echo Text::_('PLG_MIGRATION_JCONTENT_ALL_TYPES'); ?></option>
                <?php foreach($types as $value => $label){ ?>
                    <option value="<?php echo $esc($value); ?>"<?php echo $type === $value ? ' selected' : ''; ?>><?php echo Text::_($label); ?></option>
                <?php } ?>
            </select>
            <?php if(!empty($this -> items)){ ?>
                <button type="button" class="btn btn-outline-danger ms-auto" data-tz-jcontent-purge="checked"><?php
                    echo Text::_('PLG_MIGRATION_JCONTENT_PURGE_HISTORY'); ?></button>
                <button type="button" class="btn btn-danger" data-tz-jcontent-purge="all"><?php
                    echo Text::_('PLG_MIGRATION_JCONTENT_PURGE_ALL_HISTORY'); ?></button>
            <?php } ?>
        </div>

        <?php if(empty($this -> items)){ ?>
            <div class="alert alert-info">
                <?php echo Text::_('PLG_MIGRATION_JCONTENT_NO_HISTORY'); ?>
            </div>
        <?php }else{ ?>
            <p class="text-muted"><?php echo Text::_('PLG_MIGRATION_JCONTENT_HISTORY_DESC'); ?></p>
            <table class="table table-striped" id="jcontentHistory">
                <caption class="visually-hidden"><?php echo Text::_('PLG_MIGRATION_JCONTENT_HISTORY'); ?></caption>
                <thead>
                    <tr>
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col" class="w-10"><?php echo Text::_('PLG_MIGRATION_JCONTENT_TYPE'); ?></th>
                        <th scope="col"><?php echo Text::_('PLG_MIGRATION_JCONTENT_IN_JOOMLA'); ?></th>
                        <th scope="col"><?php echo Text::_('PLG_MIGRATION_JCONTENT_IN_TZ_PORTFOLIO'); ?></th>
                        <th scope="col" class="w-5"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($this -> items as $i => $item){ ?>
                        <tr class="row<?php echo $i % 2; ?>">
                            <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $item -> id); ?></td>
                            <td><?php echo isset($types[$item -> type]) ? Text::_($types[$item -> type]) : ''; ?></td>
                            <td>
                                <?php echo $item -> source !== null ? $esc($item -> source)
                                    : '<em class="text-muted">' . Text::_('PLG_MIGRATION_JCONTENT_GONE') . '</em>'; ?>
                                <span class="small text-muted">(<?php echo Text::_('JGRID_HEADING_ID'); ?>: <?php echo (int) $item -> meta_id; ?>)</span>
                            </td>
                            <td>
                                <?php if($item -> title !== null && isset($edit[$item -> type])){ ?>
                                    <a href="<?php echo Route::_($edit[$item -> type] . (int) $item -> data_id); ?>"><?php echo $esc($item -> title); ?></a>
                                <?php }else{ ?>
                                    <em class="text-muted"><?php echo Text::_('PLG_MIGRATION_JCONTENT_GONE'); ?></em>
                                <?php } ?>
                                <span class="small text-muted">(<?php echo Text::_('JGRID_HEADING_ID'); ?>: <?php echo (int) $item -> data_id; ?>)</span>
                            </td>
                            <td><?php echo (int) $item -> id; ?></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>

            <?php echo $this -> pagination -> getListFooter(); ?>
        <?php } ?>

        <input type="hidden" name="task" value="">
        <input type="hidden" name="addon_task" value="">
        <input type="hidden" name="purge_all" value="0">
        <input type="hidden" name="boxchecked" value="0">
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
