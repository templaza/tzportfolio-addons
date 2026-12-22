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
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Extension\SafeContent;

$link = 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . (int) $this->state->get('testimonials.addon_id') . '&addon_view=testimonial';
?>
<form action="<?php echo Route::_($link . '&addon_return=testimonials'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container">
        <?php if (!$this->items) { ?>
        <div class="alert alert-info"><?php echo Text::_('PLG_CONTENT_TESTIMONIALS_EMPTY'); ?></div>
        <?php } else { ?>
        <table class="table table-striped" id="testimonialList">
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col" class="w-5 text-center"><?php echo Text::_('JSTATUS'); ?></th>
                    <th scope="col"><?php echo Text::_('PLG_CONTENT_TESTIMONIALS_NAME_LABEL'); ?></th>
                    <th scope="col" class="w-40 d-none d-md-table-cell"><?php echo Text::_('PLG_CONTENT_TESTIMONIALS_QUOTE_LABEL'); ?></th>
                    <th scope="col" class="d-none d-lg-table-cell"><?php echo Text::_('PLG_CONTENT_TESTIMONIALS_ARTICLES_LABEL'); ?></th>
                    <th scope="col" class="w-5 text-center"><?php echo Text::_('PLG_CONTENT_TESTIMONIALS_RATING_LABEL'); ?></th>
                    <th scope="col" class="w-5 text-center"><?php echo Text::_('JFIELD_ORDERING_LABEL'); ?></th>
                    <th scope="col" class="w-5"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->items as $i => $item) {
                    $value     = $item->value;
                    $published = (int) $item->published === 1; ?>
                <tr class="row<?php echo $i % 2; ?>">
                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $item->id); ?></td>
                    <td class="text-center">
                        <span class="icon-<?php echo $published ? 'publish' : 'unpublish'; ?>" aria-hidden="true"></span>
                        <span class="visually-hidden"><?php echo Text::_($published ? 'JPUBLISHED' : 'JUNPUBLISHED'); ?></span>
                    </td>
                    <th scope="row">
                        <a href="<?php echo Route::_($link . '&layout=edit&return=testimonials&id=' . (int) $item->id); ?>"><?php echo SafeContent::escape($value->name); ?></a>
                        <?php if ($value->featured) { ?>
                        <span class="icon-star" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('JFEATURED'); ?></span>
                        <?php } ?>
                        <div class="small fw-normal"><?php echo SafeContent::escape(implode(', ', array_filter([$value->role, $value->company], 'strlen'))); ?></div>
                    </th>
                    <td class="d-none d-md-table-cell"><?php echo SafeContent::escape(mb_strimwidth($value->quote, 0, 160, '…')); ?></td>
                    <td class="d-none d-lg-table-cell"><?php echo $item->articles ? SafeContent::escape(implode(', ', $item->articles)) : '<span class="text-muted">' . Text::_('JNONE') . '</span>'; ?></td>
                    <td class="text-center"><?php echo $value->rating ?: '–'; ?></td>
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
