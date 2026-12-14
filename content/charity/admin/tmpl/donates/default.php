<?php
/*------------------------------------------------------------------------

# TZ Membership Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2018 TemPlaza.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$addon_id   = (int) $this -> state -> get('donates.addon_id');
$esc        = static function($value){
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
};
?>
<form action="<?php echo Route::_('index.php?option=com_tz_portfolio&view=addon_datas&addon_id=' . $addon_id . '&addon_view=donates&addon_return=donates'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container">
        <?php if (empty($this -> items)): ?>
            <div class="alert alert-info">
                <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
            </div>
        <?php else: ?>
            <table class="table table-striped" id="articleList">
                <thead>
                    <tr>
                        <td class="w-1 text-center">
                            <?php echo HTMLHelper::_('grid.checkall'); ?>
                        </td>
                        <th scope="col">
                            <?php echo Text::_('Name'); ?>
                        </th>
                        <th scope="col">
                            <?php echo Text::_('Email'); ?>
                        </th>
                        <th scope="col">
                            <?php echo Text::_('Amount'); ?>
                        </th>
                        <th scope="col">
                            <?php echo Text::_('Article'); ?>
                        </th>
                        <th scope="col">
                            <?php echo Text::_('Date'); ?>
                        </th>
                        <th scope="col">
                            <?php echo Text::_('Transaction'); ?>
                        </th>
                        <th scope="col" class="w-5">
                            <?php echo Text::_('JGRID_HEADING_ID'); ?>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($this -> items as $i => $item):
                        $item -> value  = is_object($item -> value) ? $item -> value : new \stdClass(); ?>
                        <tr class="row<?php echo $i % 2; ?>">
                            <td class="text-center">
                                <?php echo HTMLHelper::_('grid.id', $i, (int) $item -> id); ?>
                            </td>
                            <td><?php echo $esc(trim(($item -> value -> first_name ?? '') . ' ' . ($item -> value -> last_name ?? ''))); ?></td>
                            <td><?php echo $esc($item -> value -> payer_email ?? ''); ?></td>
                            <td><?php echo $esc(($item -> value -> mc_gross ?? '') . ' ' . ($item -> value -> mc_currency ?? '')); ?></td>
                            <td><?php echo $esc($item -> value -> item_number ?? ''); ?></td>
                            <td><?php echo $esc($item -> value -> payment_date ?? ''); ?></td>
                            <td><?php echo $esc($item -> value -> txn_id ?? ''); ?></td>
                            <td><?php echo (int) $item -> id; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this -> pagination -> getListFooter(); ?>
        <?php endif; ?>
        <input type="hidden" name="task" value="" />
        <input type="hidden" name="boxchecked" value="0" />
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
