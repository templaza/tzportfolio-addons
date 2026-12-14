<?php

/**
 * Created by PhpStorm.
 * User: Ngoc Tu
 * Date: 5/16/2016
 * Time: 11:57 AM
 */

// No direct access
defined('_JEXEC') or die;

class PlgTZ_Portfolio_PlusContentModelButton extends JModelList
{

    protected function populateState($ordering = null, $direction = null)
    {
        $app = JFactory::getApplication();
        $input = $app->input;

        $this->setState('filter.catid', null);
        $this->setState('filter.content_id', null);
//        $this->setState('list.music_order', 'rdate');

        parent::populateState($ordering, $direction);

    }
    protected function getStoreId($id = '')
    {
        // Add the list state to the store id.
        $id .= ':' . $this->getState('list.start');
        $id .= ':' . $this->getState('list.limit');
        $id .= ':' . $this->getState('filter.content_id');
        $id .= ':' . serialize($this->getState('filter.catid'));
//        $id .= ':' . $this->getState('list.music_order');
        $id .= ':' . $this->getState('list.ordering');
        $id .= ':' . $this->getState('list.direction');

        return md5($this->context . ':' . $id);
    }

    protected function getListQuery()
    {
        $db = $this->getDbo();
        $query = $db->getQuery(true);
        $query->select('DISTINCT d.*');
        $query->from($db->quoteName('#__tz_portfolio_plus_addon_data').' AS d');
//        $query -> join('INNER', '#__tz_portfolio_plus_content AS c ON FIND_IN_SET(c.id, substring_index(substring_index(d.value, '
//            .$db -> quote('"contentid":"').', -1), '.$db -> quote('"').',1)'.')');
        $query -> join('INNER', '#__tz_portfolio_plus_content AS c ON c.id = d.content_id');
        $query ->join('INNER', '#__tz_portfolio_plus_content_category_map AS cm ON cm.contentid = c.id');
        $query ->join('INNER', '#__tz_portfolio_plus_categories AS cc ON cc.id = cm.catid');
        $query -> join('INNER', '#__tz_portfolio_plus_extensions AS e ON e.id = d.extension_id');

        if($addon = TZ_Portfolio_PlusPluginHelper::getPlugin('content', 'button')) {
            $query->where('d.extension_id =' .(int) $addon -> id);
        }
        $query -> where('d.element ='.$db -> quote('button'));

//        $query->where('FIND_IN_SET( ' . $this->getState('filter.contentid')
//            . ', substring_index( substring_index( d.value, '
//            . $db->quote('"contentid":"') . ', -1 ) , '
//            . $db->quote('","') . ', 1 ) ) >0');
        if($content_id = $this -> getState('filter.content_id')){
            $query -> where('d.content_id = '.$content_id);
        }
        $query -> where('d.published = 1');

        if($catid = $this -> getState('filter.catid', null)) {
            if(is_array($catid)){
                $query -> where('cc.id IN('.implode(',', $catid).')');
            }else{
                $query -> where('cc.id = '.(int) $catid);
            }
        }
//        var_dump($query -> dump()); die();

        return $query;
    }

    public function getItems()
    {
        if ($items = parent::getItems()) {
            $data = array();
            foreach ($items as &$item) {
                if ($item->value && is_string($item->value)) {
                    $value = json_decode($item->value);
//                    if (isset($value->file_names) && $value->file_names) {
//                        $value->file_names = explode('|', $value->file_names);
//                    }
                    $item->value = $value;
                }
            }
            return $items;
        }
        return false;
    }

    public function styleInit($item) {
        if (isset($item->button_items) && is_object($item->button_items)) :
            $doc = JFactory::getDocument();
            foreach ($item->button_items as $key => $button_item) :
                $addon_id = '#button-addon-' . $key;

                //Css start
                $css = '';

                //Button style
                $button_color = (isset($button_item->button_color) && $button_item->button_color) ? 'color:'.$button_item->button_color.';' : '';
                $button_color_hover = (isset($button_item->button_color_hover) && $button_item->button_color_hover) ? 'color:'.$button_item->button_color_hover.';' : '';
                $button_background_color = (isset($button_item->button_background) && $button_item->button_background) ? 'background-color:'.$button_item->button_background.';' : '';
                $button_background_color_hover = (isset($button_item->button_background_hover) && $button_item->button_background_hover) ? 'background-color:'.$button_item->button_background_hover.';' : '';
                $button_border_radius = (isset($button_item->button_border_radius) && $button_item->button_border_radius != '') ? 'border-radius:'.$button_item->button_border_radius.';' : '';
                $button_style = '';

                if (isset($button_item->button_font) && $button_item->button_font) {
                    $button_style       .=      TZ_Portfolio_PlusContentHelper::font_style($button_item->button_font);
                }

                //Button Margin

                $button_margin = '';
                $button_margin_sm = "";
                $button_margin_xs = "";
                if (isset($button_item->button_margin) && trim($button_item->button_margin)) {
                    $margin        =   TZ_Portfolio_PlusContentHelper::padding_margin($button_item->button_margin,'margin');
                    if ($margin) {
                        $button_margin       .=  $margin->md;
                        $button_margin_sm    .=  $margin->sm;
                        $button_margin_xs    .=  $margin->xs;
                    }
                }

                //Button Padding
                $button_padding = '';
                $button_padding_sm = '';
                $button_padding_xs = '';
                if (isset($button_item->button_padding) && trim($button_item->button_padding)) {
                    $padding        =   TZ_Portfolio_PlusContentHelper::padding_margin($button_item->button_padding, 'padding');
                    if ($padding) {
                        $button_padding         .=  $padding->md;
                        $button_padding_sm      .=  $padding->sm;
                        $button_padding_xs      .=  $padding->xs;
                    }
                }

                if ($button_style || $button_color || $button_background_color || $button_padding || $button_margin) {
                    $css .= $addon_id . ' .tz-btn {';
                    $css .= $button_color;
                    $css .= $button_background_color;
                    $css .= $button_border_radius;
                    $css .= $button_style;
                    if ($button_padding) {
                        $css .= $button_padding;
                    }
                    if ($button_margin) {
                        $css .= $button_margin;
                    }
                    $css .= '}';
                }

                $css .= '@media (min-width: 768px) and (max-width: 991px) {';
                if ($button_margin_sm) {
                    $css .= $addon_id . ' .tz-btn {';
                    $css .= $button_margin_sm;
                    $css .= '}';
                }
                if ($button_padding_sm) {
                    $css .= $addon_id . ' .tz-btn {';
                    $css .= $button_padding_sm;
                    $css .= '}';
                }
                $css .= '}';


                $css .= '@media (max-width: 767px) {';
                if ($button_margin_xs) {
                    $css .= $addon_id . ' .tz-btn {';
                    $css .= $button_margin_xs;
                    $css .= '}';
                }
                if ($button_padding_xs) {
                    $css .= $addon_id . ' .tz-btn {';
                    $css .= $button_padding_xs;
                    $css .= '}';
                }
                $css .= '}';

                //Hover options

                if($button_color_hover || $button_background_color_hover) {
                    $css .= $addon_id . ' .tz-btn {';
                    $css .= 'transition:.3s;';
                    $css .='}';
                    $css .= $addon_id . ':hover .tz-btn {';
                    $css .= $button_color_hover.$button_background_color_hover;
                    $css .='}';
                }
                $doc->addStyleDeclaration($css);
            endforeach;
        endif;
    }
}