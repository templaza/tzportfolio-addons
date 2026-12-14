<?php
/*------------------------------------------------------------------------

# TZ Portfolio Plus Extension

# ------------------------------------------------------------------------

# author    DuongTVTemPlaza

# copyright Copyright (C) 2015 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.templaza.com

# Technical Support:  Forum - http://templaza.com/Forum

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

$form   = $this -> form;
$group  = 'media.'.$this -> _name;
$image  = null;
if($this -> item && isset($this -> item -> media)){
    $image  = $this -> item -> media;
    if(isset($image[$this -> _name])) {
        $image = $image[$this->_name];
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