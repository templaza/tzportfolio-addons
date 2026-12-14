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

// No direct access.
defined('_JEXEC') or die;

$form   = $this -> form;
$group  = 'media.'.$this -> _name;
$link  = null;
if($this -> item && isset($this -> item -> media)){
    $link  = $this -> item -> media;
    if(isset($link[$this -> _name])) {
        $link = $link[$this -> _name];
    }
}
?>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('title',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('title',$group);?>
    </div>
</div>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('url',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('url',$group);?>
    </div>
</div>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('follow',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('follow',$group);?>
    </div>
</div>
<div class="control-group">
    <div class="control-label"><?php echo $form -> getLabel('target',$group);?></div>
    <div class="controls">
        <?php echo $form -> getInput('target',$group);?>
    </div>
</div>
