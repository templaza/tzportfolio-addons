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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Extension\SafeContent;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Client_proofing\Site\Helper\GalleryHelper;

$link   = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . (int) $this->state->get('galleries.addon_id') . '&addon_view=';
$search = (string) $this->state->get('filter.search');
$colors = ['open' => 'primary', 'submitted' => 'success', 'closed' => 'secondary'];
?>
<form action="<?php echo Route::_($link . 'galleries&addon_return=galleries'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container">
        <div class="input-group w-auto mb-3" style="max-width: 24rem">
            <input type="search" class="form-control" name="filter_search" value="<?php echo SafeContent::escape($search); ?>"
                   aria-label="<?php echo Text::_('JSEARCH_FILTER'); ?>" placeholder="<?php echo Text::_('JSEARCH_FILTER'); ?>">
            <button type="submit" class="btn btn-primary"><span class="icon-search" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></span></button>
        </div>
        <?php if (!$this->items) { ?>
        <div class="alert alert-info"><?php echo Text::_($search !== '' ? 'JGLOBAL_NO_MATCHING_RESULTS' : 'PLG_CONTENT_CLIENT_PROOFING_NO_GALLERIES'); ?></div>
        <?php } else { ?>
        <table class="table table-striped" id="galleryList">
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col" class="w-10"><?php echo Text::_('JSTATUS'); ?></th>
                    <th scope="col"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_TITLE_LABEL'); ?></th>
                    <th scope="col" class="w-10"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_CHOSEN'); ?></th>
                    <th scope="col" class="w-15 d-none d-md-table-cell"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_EXPIRES_LABEL'); ?></th>
                    <th scope="col" class="w-10 d-none d-lg-table-cell"><?php echo Text::_('JDATE'); ?></th>
                    <th scope="col" class="w-5 d-none d-md-table-cell"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->items as $i => $item) {
                    $gallery = $item->value;
                    $chosen  = count(GalleryHelper::chosen($gallery)); ?>
                <tr class="row<?php echo $i % 2; ?>">
                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $item->id); ?></td>
                    <td><span class="badge bg-<?php echo $colors[$gallery->status]; ?>"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_BADGE_' . strtoupper($gallery->status)); ?></span></td>
                    <th scope="row" class="text-break">
                        <a href="<?php echo Route::_($link . 'gallery&layout=edit&return=galleries&id=' . (int) $item->id); ?>"><?php echo SafeContent::escape($gallery->title); ?></a>
                        <div class="small fw-normal"><?php echo SafeContent::escape(implode(' · ', array_filter([$gallery->client, $gallery->email], 'strlen'))); ?></div>
                    </th>
                    <td><?php echo Text::sprintf('PLG_CONTENT_CLIENT_PROOFING_COUNT_LIMIT', $chosen, count($gallery->photos)); ?></td>
                    <td class="d-none d-md-table-cell">
                        <?php echo $gallery->expires !== '' ? HTMLHelper::_('date', $gallery->expires, Text::_('DATE_FORMAT_LC4'), false) : ''; ?>
                        <?php if (GalleryHelper::isExpired($gallery)) { ?><span class="badge bg-secondary"><?php echo Text::_('PLG_CONTENT_CLIENT_PROOFING_EXPIRED'); ?></span><?php } ?>
                    </td>
                    <td class="text-nowrap d-none d-lg-table-cell"><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4')); ?></td>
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
