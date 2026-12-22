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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Leads\Extension\SafeContent;

$link    = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . (int) $this->state->get('leads.addon_id') . '&addon_view=';
$search  = (string) $this->state->get('filter.search');
$current = (string) $this->state->get('filter.status');
$colors  = ['new' => 'primary', 'contacted' => 'info', 'quoted' => 'warning text-dark', 'won' => 'success', 'lost' => 'secondary'];
?>
<form action="<?php echo Route::_($link . 'leads&addon_return=leads'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <div class="input-group w-auto">
                <input type="search" class="form-control" name="filter_search" value="<?php echo SafeContent::escape($search); ?>"
                       aria-label="<?php echo Text::_('JSEARCH_FILTER'); ?>" placeholder="<?php echo Text::_('JSEARCH_FILTER'); ?>">
                <button type="submit" class="btn btn-primary"><span class="icon-search" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></span></button>
            </div>
            <select class="form-select w-auto" name="filter_status" aria-label="<?php echo Text::_('JSTATUS'); ?>" onchange="this.form.submit();">
                <option value=""><?php echo Text::_('JOPTION_SELECT_PUBLISHED'); ?></option>
                <?php foreach ($this->counts as $status => $count) { ?>
                <option value="<?php echo $status; ?>"<?php echo $status === $current ? ' selected' : ''; ?>><?php echo Text::_('PLG_CONTENT_LEADS_STATUS_' . strtoupper($status)), ' (', $count, ')'; ?></option>
                <?php } ?>
            </select>
        </div>
        <?php if (!$this->items) { ?>
        <div class="alert alert-info"><?php echo Text::_($search !== '' || $current !== '' ? 'JGLOBAL_NO_MATCHING_RESULTS' : 'PLG_CONTENT_LEADS_EMPTY'); ?></div>
        <?php } else { ?>
        <table class="table table-striped" id="leadList">
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col" class="w-10"><?php echo Text::_('JSTATUS'); ?></th>
                    <th scope="col" class="w-25"><?php echo Text::_('PLG_CONTENT_LEADS_NAME_LABEL'); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo Text::_('PLG_CONTENT_LEADS_PROJECT_LABEL'); ?></th>
                    <th scope="col" class="w-25 d-none d-lg-table-cell"><?php echo Text::_('PLG_CONTENT_LEADS_MESSAGE_LABEL'); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo Text::_('PLG_CONTENT_LEADS_BUDGET_LABEL'); ?></th>
                    <th scope="col" class="w-10"><?php echo Text::_('JDATE'); ?></th>
                    <th scope="col" class="w-5 d-none d-md-table-cell"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->items as $i => $item) {
                    $lead = $item->value; ?>
                <tr class="row<?php echo $i % 2; ?>">
                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $item->id); ?></td>
                    <td><span class="badge bg-<?php echo $colors[$lead->status]; ?>"><?php echo Text::_('PLG_CONTENT_LEADS_STATUS_' . strtoupper($lead->status)); ?></span></td>
                    <th scope="row" class="text-break">
                        <a href="<?php echo Route::_($link . 'lead&layout=edit&return=leads&id=' . (int) $item->id); ?>"><?php echo SafeContent::escape($lead->name ?: ($lead->email ?: '#' . (int) $item->id)); ?></a>
                        <div class="small fw-normal"><?php echo SafeContent::escape(implode(' · ', array_filter([$lead->email, $lead->phone, $lead->company], 'strlen'))); ?></div>
                    </th>
                    <td class="d-none d-md-table-cell"><?php echo SafeContent::escape($item->project); ?></td>
                    <td class="d-none d-lg-table-cell"><?php echo SafeContent::escape(mb_strimwidth($lead->message ?: implode(', ', $lead->fields), 0, 140, '…')); ?></td>
                    <td class="d-none d-lg-table-cell"><?php echo SafeContent::escape($lead->budget); ?></td>
                    <td class="text-nowrap"><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4')); ?></td>
                    <td class="d-none d-md-table-cell"><?php echo (int) $item->id; ?></td>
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
