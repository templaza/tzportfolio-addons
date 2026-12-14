<?php
/*------------------------------------------------------------------------

# Leaderprice Addon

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
if ($params->get('leaderprice_show',1)) {
    if (isset($this->leaderprice) && $leaderprice = $this->leaderprice) {
        if (isset($leaderprice->leader_items) && is_object($leaderprice->leader_items))  {
            //Title
            $title = (isset($leaderprice->title) && $leaderprice->title) ? $leaderprice->title : '';
            $heading_selector = (isset($leaderprice->title_element) && $leaderprice->title_element) ? $leaderprice->title_element : 'h3';

            //Custom Class
            $custom_class = (isset($leaderprice->custom_class) && trim($leaderprice->custom_class)) ? $leaderprice->custom_class : '';

            //Options
            $card_style = (isset($leaderprice->card_style) && trim($leaderprice->card_style)) ? $leaderprice->card_style : 'default';

            echo '<div id="tz-portfolio-plus-leaderprice" class="uk-card uk-card-body uk-card-hover uk-card-'.$card_style.' '.$custom_class.'">';
            if($title) {
                echo '<'.$heading_selector.' class="uk-card-title tz-leaderprice-title uk-margin-bottom">';
                echo $title;
                echo '</'.$heading_selector.'>';
            }
            echo '<ul class="uk-list">';
            foreach ($leaderprice->leader_items as $key => $leader_item) :
            echo '<li>';
            echo '<div class="uk-grid-small" uk-grid>';
            echo '<div class="uk-width-expand tz-leader-title" uk-leader>'.$leader_item->title.'</div><div class="tz-leader-price">'.$leader_item->price.'</div>';
            echo '</div>';
            echo '</li>';
            endforeach;
            echo '</ul>';
            echo '</div>';
        }
    }
}
