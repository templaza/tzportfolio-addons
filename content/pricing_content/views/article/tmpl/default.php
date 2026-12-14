<?php
/*------------------------------------------------------------------------

# Pricing_Content Addon

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2021 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
$params = $this->params;
if ($params->get('pricing_content_show',1)) {
    if (isset($this->pricing_content) && $pricing_content = $this->pricing_content) {
        if (isset($pricing_content->prices) && is_object($pricing_content->prices))  {
            //Options
            $custom_class = (isset($pricing_content->custom_class) && trim($pricing_content->custom_class)) ? ' '.$pricing_content->custom_class : '';
            $column     =   [];
            $column[]   =   (isset($pricing_content->column_lg) && $pricing_content->column_lg) ? 'col-lg-' . 12/$pricing_content->column_lg : 'col-lg-6';
            $column[]   =   (isset($pricing_content->column_md) && $pricing_content->column_md) ? 'col-md-' . 12/$pricing_content->column_md : 'col-md-6';
            $column[]   =   (isset($pricing_content->column_sm) && $pricing_content->column_sm) ? 'col-sm-' . 12/$pricing_content->column_sm : 'col-sm-12';
            $column[]   =   (isset($pricing_content->column) && $pricing_content->column) ? 'col-' . 12/$pricing_content->column : 'col-12';
            echo '<div class="pricing-content-container'.$custom_class.'">';
            echo '<div class="row gx-4">';
            foreach ($pricing_content->prices as $key => $pricing_item) {
                echo '<div class="'.implode(' ', $column).'">';
                echo '<div class="pricing-content">';
                //Title
                $title = (isset($pricing_item->title) && $pricing_item->title) ? $pricing_item->title : '';
                $heading_selector = (isset($pricing_item->title_element) && $pricing_item->title_element) ? $pricing_item->title_element : 'h6';

                if($title) {
                    echo '<'.$heading_selector.' class="tz-pricing-content-title">';
                    echo $title;
                    echo '</'.$heading_selector.'>';
                }

                //Meta
                $meta_text = (isset($pricing_item->meta_text) && $pricing_item->meta_text) ? $pricing_item->meta_text : '';
                $meta_element = (isset($pricing_item->meta_element) && $pricing_item->meta_element) ? $pricing_item->meta_element : 'div';

                if($meta_text) {
                    echo '<'.$meta_element.' class="tz-pricing-content-meta">';
                    echo $meta_text;
                    echo '</'.$meta_element.'>';
                }

                //Price
                $price = (isset($pricing_item->price) && $pricing_item->price) ? $pricing_item->price : '';
                $price_element = (isset($pricing_item->price_element) && $pricing_item->price_element) ? $pricing_item->price_element : 'h5';

                if($price) {
                    echo '<'.$price_element.' class="tz-pricing-content-price">';
                    echo $price;
                    echo '</'.$price_element.'>';
                }

                //Price Meta
                $price_meta = (isset($pricing_item->price_meta) && $pricing_item->price_meta) ? $pricing_item->price_meta : '';
                $price_meta_element = (isset($pricing_item->price_meta_element) && $pricing_item->price_meta_element) ? $pricing_item->price_meta_element : 'div';

                if($price_meta) {
                    echo '<'.$price_meta_element.' class="tz-pricing-content-price-meta">';
                    echo $price_meta;
                    echo '</'.$price_meta_element.'>';
                }

                //Description
                $description = (isset($pricing_item->description) && $pricing_item->description) ? $pricing_item->description : '';

                if($description) {
                    echo '<div class="tz-pricing-content-description">';
                    echo $description;
                    echo '</div>';
                }

                echo '</div>';
                echo '</div>';
            }
            echo '</div>';
            echo '</div>';
        }
    }
}