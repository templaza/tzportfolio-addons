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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Gallery\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnAdminModel;

class GalleryModel extends AddOnAdminModel {

    // This function to upload and save data with data saved in com
    public function save($data){
        $gallery        =   $data['value']['gallery_content'];
        $app            =   Factory::getApplication();
        $input          =   $app -> input;

        // Get params
        $params         =   $this -> getState('params');
        $tmp_folder     =   $gallery['gallery_folder'];
        unset($data['value']['gallery_content']['gallery_folder']);
        $grid_images    =   isset($gallery['gallery_image'])?$gallery['gallery_image']:array();
        $grid_source    =   isset($gallery['gallery_source'])?$gallery['gallery_source']:array();
        unset($data['value']['gallery_content']['gallery_source']);
        $grid_title     =   isset($gallery['gallery_image_title'])?$gallery['gallery_image_title']:array();
        $config         =   Factory::getApplication()->getConfig();
        $tmp_part       =   $config->get('tmp_path') . '/' .$tmp_folder ;

        $tmp_dest       =   JPATH_ROOT.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR.'tz_portfolio_plus'.DIRECTORY_SEPARATOR.'gallery';
        $arr_server     =   array();
        $arr_client     =   array();

        if(count($grid_source)){
            for ($i = 0; $i<count($grid_source); $i++) {
                $grid_data              =   new \stdClass();
                $grid_data -> image     =   $grid_images[$i];
                $grid_data -> title     =   $grid_title[$i];
                switch ($grid_source[$i]) {
                    case 'server':
                        $arr_server[]   =   $grid_data;
                        break;
                    case 'client':
                        $arr_client[]   =   $grid_data;
                        break;
                }
            }
        }

        if ($params && $image_size = $params->get('gallery_size')) {
            if($image_size && !is_array($image_size) && preg_match_all('/(\{.*?\})/',$image_size,$match)) {
                $image_size = $match[1];
            }
        }

        if (count($arr_client) && !Folder::exists($tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'])) {
            Folder::create($tmp_dest.DIRECTORY_SEPARATOR.$data['content_id']);
        }
        if($input -> getCmd('task') == 'save2copy' && $input -> getInt('id')){
            if (Folder::exists($tmp_dest.DIRECTORY_SEPARATOR. $input -> getInt('id'))) {
                Folder::copy($input -> getInt('id'), $data['content_id'], $tmp_dest, true);
            }
        }

        // Delete all unnecessary image
        if (Folder::exists($tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'])) {
            $img_server     =   Folder::files($tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'], '.', false, false);
            if (count($img_server)) {
                foreach ($img_server as $img) {
                    $img_flag   =   false;
                    for($i = 0; $i<count($arr_server); $i++) {
                        if ($arr_server[$i] -> image == $img) {
                            $img_flag   =   true;
                            break;
                        }
                    }
                    if (!$img_flag) {
                        File::delete($tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'].DIRECTORY_SEPARATOR.$img);

                        //Delete resize file
                        if (isset($image_size) && count($image_size)) {
                            foreach ($image_size as $_size) {
                                $size = json_decode($_size);

                                $resizePath = $tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'].DIRECTORY_SEPARATOR.'resize' . DIRECTORY_SEPARATOR
                                    . File::stripExt($img)
                                    . '_' . $size->image_name_prefix . '.' . File::getExt($img);
                                if (File::exists($resizePath)) {
                                    File::delete($resizePath);
                                }
                            }
                        }
                    }
                }
            }
        }

        // Move upload image from tmp to images folder
        for ($i = 0; $i<count($arr_client); $i++) {
            if (File::exists($tmp_part. '/' . $arr_client[$i] -> image)) {
                File::move($tmp_part. '/' . $arr_client[$i] -> image, $tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'].DIRECTORY_SEPARATOR.basename($arr_client[$i] -> image));
            }

            if (!Folder::exists($tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'].DIRECTORY_SEPARATOR.'resize')) {
                Folder::create($tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'].DIRECTORY_SEPARATOR.'resize');
            }

            if (isset($image_size) && count($image_size)) {
                foreach ($image_size as $_size) {
                    $size = json_decode($_size);
                    $tmpresizePath = $tmp_part.DIRECTORY_SEPARATOR.'resize' . DIRECTORY_SEPARATOR
                        . File::stripExt($arr_client[$i] -> image)
                        . '_' . $size->image_name_prefix . '.' . File::getExt($arr_client[$i] -> image);
                    $resizePath = $tmp_dest.DIRECTORY_SEPARATOR.$data['content_id'].DIRECTORY_SEPARATOR.'resize' . DIRECTORY_SEPARATOR
                        . File::stripExt($arr_client[$i] -> image)
                        . '_' . $size->image_name_prefix . '.' . File::getExt($arr_client[$i] -> image);
                    if (File::exists($tmpresizePath)) {
                        File::move($tmpresizePath, $resizePath);
                    }
                }
            }
        }
        if (Folder::exists($tmp_part)) {
            Folder::delete($tmp_part);
        }
        return parent::save($data);
    }

    public function delete(&$article){
        if($article){
            if(is_object($article)){
                if($article -> id && !empty($article -> id)) {
                    $tmp_dest       =   JPATH_ROOT.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR
                        .'tz_portfolio_plus'.DIRECTORY_SEPARATOR.'gallery';

                    if (is_dir($tmp_dest.DIRECTORY_SEPARATOR.$article->id)) {
                        Folder::delete($tmp_dest.DIRECTORY_SEPARATOR.$article->id);
                    }
                }
            }
        }
    }
}