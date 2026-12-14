<?php
/*------------------------------------------------------------------------

# TZ MemberShip Extension

# ------------------------------------------------------------------------

# Author:    Sonny

# Copyright: Copyright (C) 2011-2018 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('behavior.formvalidator');
?>
<form action="<?php echo $this->action; ?>" method="post" name="adminForm" id="adminForm">
    <div class="main-card">
        <?php
        $uitab  = class_exists('\Joomla\CMS\HTML\Helpers\UiTab')?'uitab':'bootstrap';
        echo HTMLHelper::_($uitab.'.startTabSet', 'myTab', array('active' => 'general')); ?>
        <?php echo HTMLHelper::_($uitab.'.addTab', 'myTab', 'general', Text::_('JDETAILS')); ?>
            <fieldset class="adminform form-horizontal">
                <?php echo $this -> form -> renderField('title'); ?>
                <?php echo $this -> form -> renderField('code'); ?>
                <?php echo $this -> form -> renderField('sign'); ?>
                <?php echo $this -> form -> renderField('display'); ?>
                <?php echo $this -> form -> renderField('position'); ?>
                <?php echo $this -> form -> renderField('default'); ?>
                <?php echo $this -> form -> renderField('published'); ?>
                <?php echo $this -> form -> renderField('description'); ?>
                <?php echo $this -> form -> renderField('id'); ?>
            </fieldset>
        <?php echo HTMLHelper::_($uitab.'.endTab'); ?>
        <?php echo HTMLHelper::_($uitab.'.endTabSet'); ?>

        <input type="hidden" name="task" value="" />
        <input type="hidden" name="jform[element]" value="currency" />
        <?php echo HTMLHelper::_( 'form.token' ); ?>
    </div>
</form>