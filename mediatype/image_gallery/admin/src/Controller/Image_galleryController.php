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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Image_gallery\Administrator\Controller;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Image\Image;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Controller\AddonController;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

// No direct access
defined('_JEXEC') or die;

class Image_galleryController extends AddonController{

    public function ajax()
    {
        header('Content-Type: application/json');
        try {
            $japp   = Factory::getApplication();
            $input  = $japp -> input;

            if(!$japp->isClient('administrator') && $input -> get('view') != 'addon'){
                throw new \RuntimeException('You are not authorized!');
            }

            // Get the uploaded file information.
            // Do not change the filter type 'raw'. We need this to let files containing PHP code to upload. See JInputFiles::get.
            $userfile   =   $input->files->get('file', null, 'raw');
            $folder     =   $input->get('folder','');
            if (
                !isset($userfile['error']) ||
                is_array($userfile['error'])
            ) {
                throw new \RuntimeException('Invalid parameters.');
            }

            switch ($userfile['error']) {
                case UPLOAD_ERR_OK:
                    break;
                case UPLOAD_ERR_NO_FILE:
                    throw new \RuntimeException('No file sent.');
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    throw new \RuntimeException('Exceeded filesize limit.');
                default:
                    throw new \RuntimeException('Unknown errors.');
            }

            // Build the appropriate paths.
            $filename           =   ApplicationHelper::stringURLSafe(File::stripExt($userfile['name'])).'.'
                .File::getExt($userfile['name']);

            $config             =   Factory::getApplication()->getConfig();
            $tmp_dest           =   $config->get('tmp_path') . '/' .$folder . '/' . $filename;
            $tmp_resize_folder  =   $config->get('tmp_path') . '/' .$folder . '/resize';
            $tmp_src            =   $userfile['tmp_name'];
            if (!File::upload($tmp_src, $tmp_dest)) {
                throw new \RuntimeException('Failed to move uploaded file.');
            }

            // Resize image
            if (Folder::create($tmp_resize_folder)) {
                $addon      =   AddonHelper::getAddOn('mediatype','image_gallery');
                $params     =   new Registry($addon->params);
                if ($params && $image_size = $params->get('image_gallery_size')) {
                    if($image_size && !is_array($image_size) && preg_match_all('/(\{.*?\})/',$image_size,$match)) {
                        $image_size = $match[1];
                    }
                    $image_gallery   =   new Image();

                    $image_gallery -> destroy();
                    $image_gallery -> loadFile($tmp_dest);

                    foreach ($image_size as $_size) {
                        $size = json_decode($_size);

                        $newPath = $tmp_resize_folder . DIRECTORY_SEPARATOR
                            . File::stripExt($filename)
                            . '_' . $size->image_name_prefix . '.' . File::getExt($filename);

                        // Create new ratio from new with of image size param
                        $imageProperties   = $image_gallery->getImageFileProperties($tmp_dest);
                        $newH              = ($imageProperties->height * $size->width) / ($imageProperties->width);
                        $newImage          = $image_gallery->resize($size->width, $newH);

                        // Before upload image to file must delete original file
                        if (file_exists($newPath)) {
                            // Execute delete image
                            File::delete($newPath);
                        }

                        // Generate image to file
                        if (!$newImage->toFile($newPath, $imageProperties->type)) {
                            throw new \RuntimeException('Failed to resize image!');
                        }

                    }
                } else {
                    throw new \RuntimeException('Failed to read Addon parameter.');
                }
            } else {
                throw new \RuntimeException('Failed to create resize folder!.');
            }

            // All good, send the response
            echo json_encode([
                'status' => 'ok',
                'name'  => $filename
            ]);

        } catch (\RuntimeException $e) {
            // Something went wrong, send the err message as JSON
            http_response_code(400);

            echo json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
        die();
    }

    public function delete() {
        header('Content-Type: application/json');
        try {
            $japp   = Factory::getApplication();
            if(!$japp->isClient('administrator')){
                throw new \RuntimeException('You are not authorized!');
            }
            // Get the uploaded file information.
            $input    = $japp->input;

            // Do not change the filter type 'raw'. We need this to let files containing PHP code to upload. See JInputFiles::get.
            $file       =   $input->get('file', '');

            $source     =   $input->get('data_source', '');
            if (!$file || !$source) {
                throw new \RuntimeException('Invalid parameters.');
            }
            if ($source == 'client') {
                $folder             =   $input->get('tmp_folder','');
                // Build the appropriate paths.
                $config             =   Factory::getConfig();
                $folder             =   $config->get('tmp_path') . '/' .$folder ;
            } else {
                $article_id         =   $input->get('article_id', 0);
                if (!$article_id) {
                    throw new \RuntimeException('Invalid parameters.');
                }
                $folder             =   JPATH_ROOT.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR
                    .'tz_portfolio'.DIRECTORY_SEPARATOR.'image_gallery'.DIRECTORY_SEPARATOR.$article_id;
            }

            if (!File::delete( $folder . '/' . $file)) {
                throw new \RuntimeException('Failed to delete file.');
            }

            // Resize image
            $addon      = AddonHelper::getAddOn('mediatype','image_gallery');
            $params     =   new Registry($addon->params);
            if ($params && $image_size = $params->get('image_gallery_size')) {
                if($image_size && !is_array($image_size) && preg_match_all('/(\{.*?\})/',$image_size,$match)) {
                    $image_size = $match[1];
                }

                foreach ($image_size as $_size) {
                    $size = json_decode($_size);

                    if (!File::delete($folder. DIRECTORY_SEPARATOR. 'resize' . DIRECTORY_SEPARATOR
                        . File::stripExt($file)
                        . '_' . $size->image_name_prefix . '.' . File::getExt($file))){
                        throw new \RuntimeException('Failed to delete resize file.');
                    }
                }
            } else {
                throw new \RuntimeException('Failed to read Addon parameter.');
            }

            // All good, send the response
            echo json_encode([
                'status' => 'ok',
                'name'  => $file
            ]);

        } catch (\RuntimeException $e) {
            // Something went wrong, send the err message as JSON
            http_response_code(400);

            echo json_encode([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
        die();
    }
}