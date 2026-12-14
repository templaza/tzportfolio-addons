<?php
/*------------------------------------------------------------------------

# Progress Addon

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2021 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

$params = $this->params;
if ($params->get('progress_show',1)) {
    if (isset($this->progress) && $progress = $this->progress) {
        if (isset($progress->progress_items) && is_object($progress->progress_items))  {
            //Title
            $title = (isset($progress->title) && $progress->title) ? $progress->title : '';
            $heading_selector = (isset($progress->title_element) && $progress->title_element) ? $progress->title_element : 'h3';

            //Custom Class
            $custom_class = (isset($progress->custom_class) && trim($progress->custom_class)) ? $progress->custom_class : '';

            //Options
            $column     =   [];
            $column[]   =   (isset($progress->column_lg) && $progress->column_lg) ? 'col-lg-' . 12/$progress->column_lg : 'col-lg-6';
            $column[]   =   (isset($progress->column_md) && $progress->column_md) ? 'col-md-' . 12/$progress->column_md : 'col-md-6';
            $column[]   =   (isset($progress->column_sm) && $progress->column_sm) ? 'col-sm-' . 12/$progress->column_sm : 'col-sm-12';
            $column[]   =   (isset($progress->column) && $progress->column) ? 'col-' . 12/$progress->column : 'col-12';


            echo '<div id="tz-portfolio-plus-progress" class="'.$custom_class.'">';
            if($title) {
                echo '<'.$heading_selector.' class="uk-card-title tz-progress-title uk-margin-bottom">';
                echo $title;
                echo '</'.$heading_selector.'>';
            }
            echo '<div class="row">';
            foreach ($progress->progress_items as $key => $progress_item) :
            echo '<div class="'.implode(' ', $column).'">';
            echo '<div class="progress-title">'.$progress_item->title.'</div>';
            echo '<div class="progress mb-3">';
            echo '<div class="progress-bar" role="progressbar" aria-label="'.$progress_item->title.'" style="width: '.$progress_item->value.'%;" aria-valuenow="'.$progress_item->value.'" aria-valuemin="0" aria-valuemax="100">'.$progress_item->value.'</div>';
            echo '</div>';
            echo '</div>';
            endforeach;
            echo '</div>';
            echo '</div>';
        }
    }
}
