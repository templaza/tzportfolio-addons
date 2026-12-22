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
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');
?>
<form action="<?php echo Route::_($this->action); ?>" method="post" name="adminForm" id="adminForm" class="form-validate">
    <div class="main-card p-3">
        <div class="row">
            <div class="col-lg-8">
                <?php foreach (['quote', 'name', 'role', 'company', 'link', 'photo', 'rating'] as $name) {
                    echo $this->form->renderField($name);
                } ?>
            </div>
            <div class="col-lg-4">
                <?php foreach (['articles', 'published', 'featured', 'ordering', 'id'] as $name) {
                    echo $this->form->renderField($name);
                } ?>
            </div>
        </div>
        <input type="hidden" name="task" value="">
        <input type="hidden" name="jform[element]" value="testimonial">
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
