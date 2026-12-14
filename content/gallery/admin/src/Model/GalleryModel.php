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

    /** Folder of the gallery images, below the site root. */
    protected const IMAGE_FOLDER    = 'images/tz_portfolio_plus/gallery';

    protected const IMAGE_TYPES     = array('bmp', 'gif', 'jpg', 'jpeg', 'png', 'webp');

    /**
     * A stored image is a plain image file name: no folder, no other file type.
     */
    protected function cleanImageName($name){
        $name   = basename(str_replace('\\', '/', is_scalar($name) ? (string) $name : ''));

        if($name === '' || $name[0] === '.' || !preg_match('/^[^\/\\\\:*?"<>|\x00-\x1f]+$/D', $name)
            || !in_array(strtolower(File::getExt($name)), self::IMAGE_TYPES, true)){
            return '';
        }

        return $name;
    }

    /**
     * The prefixes of the resized copies, from the "Image Size" option of the add-on.
     */
    protected function getSizePrefixes(){
        $params     = $this -> getState('params');
        $sizes      = $params ? $params -> get('gallery_size') : null;
        $prefixes   = array();

        if($sizes && !is_array($sizes) && preg_match_all('/(\{.*?\})/', (string) $sizes, $match)){
            $sizes  = $match[1];
        }

        foreach((array) $sizes as $size){
            $size   = is_string($size) ? json_decode($size) : (object) $size;
            if(isset($size -> image_name_prefix) && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', (string) $size -> image_name_prefix)){
                $prefixes[] = (string) $size -> image_name_prefix;
            }
        }

        return $prefixes;
    }

    // Moves the uploaded images next to the article's other images, then saves the gallery
    public function save($data){
        $gallery    = isset($data['value']['gallery_content']) && is_array($data['value']['gallery_content'])
            ? $data['value']['gallery_content'] : array();
        $input      = Factory::getApplication() -> input;
        $contentId  = (int) ($data['content_id'] ?? 0);

        if(!$contentId){
            return false;
        }

        // The temporary folder is the one the gallery field made up: nothing else is ever read or removed
        $tmpFolder  = isset($gallery['gallery_folder']) ? (string) $gallery['gallery_folder'] : '';
        $tmpPath    = preg_match('/^gallery_[a-z0-9]{6,40}$/D', $tmpFolder)
            ? Factory::getApplication() -> getConfig() -> get('tmp_path') . '/' . $tmpFolder : '';

        $images     = isset($gallery['gallery_image']) ? array_values((array) $gallery['gallery_image']) : array();
        $sources    = isset($gallery['gallery_source']) ? array_values((array) $gallery['gallery_source']) : array();
        $titles     = isset($gallery['gallery_image_title']) ? array_values((array) $gallery['gallery_image_title']) : array();

        $root       = JPATH_ROOT . '/' . self::IMAGE_FOLDER;
        $dest       = $root . '/' . $contentId;
        $prefixes   = $this -> getSizePrefixes();
        $resized    = static function($image, $prefix){
            return File::stripExt($image) . '_' . $prefix . '.' . File::getExt($image);
        };

        // "Save as Copy": the new article starts with the images of the one it was copied from
        $sourceId   = $input -> getInt('id');
        if($input -> getCmd('task') == 'save2copy' && $sourceId && $sourceId != $contentId
            && is_dir($root . '/' . $sourceId) && !is_dir($dest)){
            Folder::copy($root . '/' . $sourceId, $dest, '', true);
        }

        $keep       = array();
        $keepTitles = array();

        foreach($images as $i => $image){
            $image  = $this -> cleanImageName($image);
            $source = isset($sources[$i]) ? (string) $sources[$i] : 'server';

            if($image === ''){
                continue;
            }

            if($source == 'client'){
                // Just uploaded: move it, and its resized copies, out of the temporary folder
                if($tmpPath === '' || !is_file($tmpPath . '/' . $image)){
                    continue;
                }
                if(!is_dir($dest . '/resize')){
                    Folder::create($dest . '/resize');
                }
                if(!File::move($tmpPath . '/' . $image, $dest . '/' . $image)){
                    continue;
                }
                foreach($prefixes as $prefix){
                    if(is_file($tmpPath . '/resize/' . $resized($image, $prefix))){
                        File::move($tmpPath . '/resize/' . $resized($image, $prefix), $dest . '/resize/' . $resized($image, $prefix));
                    }
                }
            }elseif(!is_file($dest . '/' . $image)){
                continue;
            }

            if(!in_array($image, $keep, true)){
                $keep[]         = $image;
                $keepTitles[]   = isset($titles[$i]) && is_scalar($titles[$i]) ? trim(strip_tags((string) $titles[$i])) : '';
            }
        }

        // Remove the images the editor took out of the gallery
        if(is_dir($dest)){
            foreach(Folder::files($dest, '.', false, false) as $file){
                if(in_array($file, $keep, true) || $this -> cleanImageName($file) === ''){
                    continue;
                }
                File::delete($dest . '/' . $file);
                foreach($prefixes as $prefix){
                    if(is_file($dest . '/resize/' . $resized($file, $prefix))){
                        File::delete($dest . '/resize/' . $resized($file, $prefix));
                    }
                }
            }
        }

        if($tmpPath !== '' && is_dir($tmpPath)){
            Folder::delete($tmpPath);
        }

        $featured   = $this -> cleanImageName($gallery['image_featured'] ?? '');

        $data['value']['gallery_content']   = array(
            'gallery_image'         => $keep,
            'gallery_image_title'   => $keepTitles,
            'image_featured'        => in_array($featured, $keep, true) ? $featured : ($keep[0] ?? ''),
        );

        return parent::save($data);
    }

    public function delete(&$article){
        if(is_object($article) && !empty($article -> id) && (int) $article -> id > 0){
            $folder = JPATH_ROOT . '/' . self::IMAGE_FOLDER . '/' . (int) $article -> id;

            if(is_dir($folder)){
                Folder::delete($folder);
            }
        }

        return parent::delete($article);
    }
}
