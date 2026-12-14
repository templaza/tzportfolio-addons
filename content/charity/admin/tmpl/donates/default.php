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
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;


HTMLHelper::_('bootstrap.tooltip');
$addon_id = $this->state->get('currencies.addon_id');
?>
<form action="index.php?option=com_tz_portfolio&view=addon_datas&addon_id=<?php echo $addon_id; ?>&addon_view=currency&addon_return=currencies" method="post" name="adminForm" id="adminForm">
    <?php if(!empty($this -> sidebar)):?>
    <div id="j-sidebar-container" class="span2">
        <?php echo $this -> sidebar; ?>
    </div>
    <div id="j-main-container" class="span10">
        <?php else:?>
        <div id="j-main-container">
            <?php endif;?>

            <?php if (empty($this->items)){ ?>
                <div class="alert alert-no-items">
                    <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
                </div>
            <?php }else{ ?>
                <table class="table table-striped" id="articleList">
                    <thead>
                    <tr>
                        <th width="20">
                            <?php echo Text::_( 'Num' ); ?>
                        </th>
                        <th width="20">
                            <?php echo HTMLHelper::_('grid.checkall'); ?>
                        </th>
                        <th>
                            <?php echo Text::_('Currency'); ?>
                        </th>
                        <th>
                            <?php echo Text::_('Code'); ?>
                        </th>
                        <th>
                            <?php echo Text::_('Sign'); ?>
                        </th>
                        <th width="1%" nowrap>
                            <?php echo HTMLHelper::_('searchtools.sort',   'JGRID_HEADING_ID', 'd.id', $listDirn, $listOrder ); ?>
                        </th>
                    </tr>
                    </thead>
                    <tfoot>
                    <tr>
                        <td colspan="6"></td>
                    </tr>
                    </tfoot>
                    <tbody>
                    <?php
                    foreach($this -> items as $i => $item){
                        ?>
                        <tr class="row<?php echo $i%2; ?>">
                            <td align="center">
                                <?php echo $i + 1; ?>
                            </td>
                            <td>
                                <?php echo HTMLHelper::_('grid.id', $i, $item->id); ?>
                            </td>
                            <td>
                                <a href="<?php echo  Route::_( 'index.php?option=com_tz_portfolio&view=addon_datas&addon_id=20&addon_view=currency&layout=edit&return=currencies&id='
                                    .$item->id ) ;?>" title="<?php echo  Text::_( 'Title' );
                                ?>"><?php echo $item->value->title; ?></a>
                            </td>
                            <td>
                                <?php echo $item->value->code; ?>
                            </td>
                            <td>
                                <?php echo $item->value->sign; ?>
                            </td>
                            <td><?php echo $item->id; ?></td>
                        </tr>
                        <?php
                    }
                    ?>
                    </tbody>
                </table>
                <?php echo $this->pagination->getListFooter(); ?>
            <?php } ?>
            <input type="hidden" name="task" value="" />
            <input type="hidden" name="boxchecked" value="0" />
            <?php echo HTMLHelper::_( 'form.token' ); ?>
        </div>
</form>
