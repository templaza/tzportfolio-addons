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

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Team_credits\Extension\SafeContent;

$link = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . (int) $this->state->get('people.addon_id') . '&addon_view=person';
?>
<form action="<?php echo Route::_($link . '&addon_return=people'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container">
        <?php if (!$this->items) { ?>
        <div class="alert alert-info"><?php echo Text::_('PLG_CONTENT_TEAM_CREDITS_EMPTY'); ?></div>
        <?php } else { ?>
        <table class="table table-striped" id="personList">
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col" class="w-5 text-center"><?php echo Text::_('JSTATUS'); ?></th>
                    <th scope="col"><?php echo Text::_('PLG_CONTENT_TEAM_CREDITS_NAME_LABEL'); ?></th>
                    <th scope="col" class="w-10 text-center d-none d-md-table-cell"><?php echo Text::_('PLG_CONTENT_TEAM_CREDITS_LISTED_LABEL'); ?></th>
                    <th scope="col" class="w-10 text-center"><?php echo Text::_('PLG_CONTENT_TEAM_CREDITS_PROJECTS'); ?></th>
                    <th scope="col" class="w-5 text-center"><?php echo Text::_('JFIELD_ORDERING_LABEL'); ?></th>
                    <th scope="col" class="w-5"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->items as $i => $item) {
                    $person    = $item->value;
                    $published = (int) $item->published === 1; ?>
                <tr class="row<?php echo $i % 2; ?>">
                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $item->id); ?></td>
                    <td class="text-center">
                        <span class="icon-<?php echo $published ? 'publish' : 'unpublish'; ?>" aria-hidden="true"></span>
                        <span class="visually-hidden"><?php echo Text::_($published ? 'JPUBLISHED' : 'JUNPUBLISHED'); ?></span>
                    </td>
                    <th scope="row">
                        <div class="d-flex align-items-center gap-3">
                            <?php if ($person->photo !== '') { ?>
                            <img src="<?php echo SafeContent::escape(SafeContent::imageData($person->photo)['src']); ?>" alt="" width="44" height="44" class="rounded-circle object-fit-cover" loading="lazy">
                            <?php } else { ?>
                            <span class="rounded-circle bg-secondary-subtle d-inline-flex align-items-center justify-content-center small" style="width: 44px; height: 44px;" aria-hidden="true"><?php echo SafeContent::escape(SafeContent::initials($person->name)); ?></span>
                            <?php } ?>
                            <div>
                                <a href="<?php echo Route::_($link . '&layout=edit&return=people&id=' . (int) $item->id); ?>"><?php echo SafeContent::escape($person->name); ?></a>
                                <div class="small fw-normal"><?php echo SafeContent::escape($person->job); ?></div>
                            </div>
                        </div>
                    </th>
                    <td class="text-center d-none d-md-table-cell"><?php echo Text::_($person->listed ? 'JYES' : 'JNO'); ?></td>
                    <td class="text-center"><?php echo (int) $item->projects; ?></td>
                    <td class="text-center"><?php echo (int) $item->ordering; ?></td>
                    <td><?php echo (int) $item->id; ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php echo $this->pagination->getListFooter(); ?>
        <?php } ?>
        <input type="hidden" name="task" value="">
        <input type="hidden" name="boxchecked" value="0">
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
