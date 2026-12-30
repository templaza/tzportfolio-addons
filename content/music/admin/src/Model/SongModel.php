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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOnModel;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\LyricsHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\MusicHelper;

/**
 * One song in the data manager: the edit form, and saving and deleting. The data controller of
 * TZ Portfolio calls the model named after the element of the record ("song").
 */
class SongModel extends AddOnModel
{
    public $typeAlias       = 'com_tz_portfolio.content.music.song';

    protected $plugin_type  = 'content';
    protected $addon_name   = 'music';

    /** The files taken from the song: removed once the record is saved */
    protected $obsolete     = array();

    public function getItem($pk = null){
        $pk     = (!empty($pk)) ? (int) $pk : (int) $this -> getState($this -> getName() . '.id');
        $table  = $this -> getTable();
        $addon  = MusicHelper::addon();
        $found  = $pk > 0 && $addon && $table -> load($pk) && (int) $table -> extension_id === (int) $addon -> id
            && $table -> element === MusicHelper::ELEMENT;
        $item   = MusicHelper::value($found ? $table -> value : null);

        $item -> id         = $found ? (int) $table -> id : 0;
        $item -> published  = $found ? (int) $table -> published : 1;

        return $item;
    }

    protected function loadFormData(){
        return $this -> getItem();
    }

    /**
     * Checks the form and builds the row to store. The files of the song come from the stored
     * record and the uploads only, never from the form.
     *
     * @param   array  $item  The row: id, extension_id, element, value
     * @param   array  $data  The posted form
     *
     * @return  array|false
     */
    public function prepareSaveData(array $item, array $data){
        AddonHelper::loadLanguage('music', 'content');

        $this -> obsolete   = array();

        $filter = InputFilter::getInstance();
        $table  = $this -> getTable();
        $id     = (int) ($item['id'] ?? 0);
        $exists = $id > 0 && $table -> load($id);
        $value  = MusicHelper::value($exists ? $table -> value : null);

        $value -> title = trim((string) $filter -> clean($data['title'] ?? '', 'string'));

        if($value -> title === ''){
            $this -> setError(Text::sprintf('JLIB_FORM_VALIDATE_FIELD_REQUIRED', Text::_('JGLOBAL_TITLE')));
            return false;
        }

        $alias  = is_scalar($data['alias'] ?? null) ? trim((string) $data['alias']) : '';
        $alias  = ApplicationHelper::stringURLSafe($alias !== '' ? $alias : $value -> title);
        $alias  = substr(trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $alias), '-'), 0, 90);

        $value -> alias         = $this -> uniqueAlias($alias !== '' ? $alias : 'song', $id);
        $value -> thumbnail     = MusicHelper::image($data['thumbnail'] ?? '');
        $value -> description   = MusicHelper::description($data['description'] ?? '');
        $value -> contentid     = MusicHelper::ids($data['contentid'] ?? array());

        // A form without the field (an older override of the layout) keeps the words
        if(isset($data['lyrics'])){
            $value -> lyrics    = LyricsHelper::clean($data['lyrics']);
        }

        // Only a file of this song can be taken from it
        $remove = array();

        foreach(is_array($data['remove'] ?? null) ? $data['remove'] : array() as $path){
            if(is_string($path) && in_array($path, $value -> file_names, true)){
                $remove[]   = $path;
            }
        }

        $value -> file_names    = array_values(array_diff($value -> file_names, $remove));

        $files  = Factory::getApplication() -> input -> files -> get('jform', array(), 'raw');
        $files  = is_array($files) && isset($files['file']) && is_array($files['file']) ? $files['file'] : array();
        $files  = isset($files['name']) ? array($files) : $files;
        $stored = array();

        foreach($files as $file){
            if(!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
                || (string) ($file['name'] ?? '') === ''){
                continue;
            }

            $path   = $this -> upload($file, $value -> alias);

            if(!$path){
                // Nothing of a refused form is kept
                foreach($stored as $done){
                    $this -> removeFile($done, 0, true);
                }

                return false;
            }

            $stored[]   = $path;
        }

        $value -> file_names    = array_values(array_unique(array_merge($value -> file_names, $stored)));

        if(!$value -> file_names){
            foreach($stored as $done){
                $this -> removeFile($done, 0, true);
            }

            $this -> setError(Text::_('PLG_CONTENT_MUSIC_ERROR_NO_FILE'));
            return false;
        }

        $published  = (int) ($data['published'] ?? 1);

        $this -> obsolete   = $remove;

        $item['value']      = MusicHelper::encode($value);
        $item['content_id'] = 0;
        $item['published']  = in_array($published, array(0, 1), true) ? $published : 1;

        return $item;
    }

    /**
     * Called once the record is stored: the files taken from the song can go.
     */
    public function save($data){
        MusicHelper::reset();

        foreach($this -> obsolete as $path){
            $this -> removeFile($path, (int) (is_array($data) ? ($data['id'] ?? 0) : 0));
        }

        $this -> obsolete   = array();

        return true;
    }

    /**
     * Called before a record is deleted: its files go with it.
     *
     * @param   object  $table  The record
     *
     * @return  void
     */
    public function beforeDeleteData($table){
        if(is_object($table) && isset($table -> value) && ($table -> element ?? '') === MusicHelper::ELEMENT){
            foreach(MusicHelper::value($table -> value) -> file_names as $path){
                $this -> removeFile($path, (int) ($table -> id ?? 0));
            }
        }

        MusicHelper::reset();
    }

    /**
     * An alias that no other song has.
     *
     * @param   string   $alias  The alias wanted
     * @param   integer  $id     The id of the song
     *
     * @return  string
     */
    protected function uniqueAlias($alias, $id){
        $taken  = array();

        foreach(MusicHelper::rows() as $row){
            if($row -> id !== (int) $id && $row -> value -> alias !== ''){
                $taken[$row -> value -> alias]  = true;
            }
        }

        $new    = $alias;
        $i      = 2;

        while(isset($taken[$new])){
            $new    = $alias . '-' . $i++;
        }

        return $new;
    }

    /**
     * Stores an uploaded file in the folder of the add-on.
     *
     * @param   array   $file   name, tmp_name, error and size of the upload
     * @param   string  $alias  The alias of the song: the name of the stored file
     *
     * @return  string|false  The stored path, relative to the site
     */
    protected function upload(array $file, $alias){
        $params = MusicHelper::params();
        $name   = (string) ($file['name'] ?? '');
        $tmp    = (string) ($file['tmp_name'] ?? '');
        $error  = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $size   = (int) ($file['size'] ?? 0);
        $max    = MusicHelper::maxBytes($params -> get('file_size', 10));
        $ext    = MusicHelper::extension($name);

        if($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($max && $size > $max)){
            $this -> setError(Text::sprintf('PLG_CONTENT_MUSIC_ERROR_FILE', $name, Text::_('PLG_CONTENT_MUSIC_ERROR_WARNFILETOOLARGE')));
            return false;
        }

        if($error !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)){
            $this -> setError(Text::sprintf('PLG_CONTENT_MUSIC_ERROR_FILE', $name, Text::_('PLG_CONTENT_MUSIC_ERROR_UPLOAD')));
            return false;
        }

        if(strpos($name, "\0") !== false || !in_array($ext, MusicHelper::types($params -> get('file_type', '')), true)){
            $this -> setError(Text::sprintf('PLG_CONTENT_MUSIC_ERROR_FILE', $name, Text::_('PLG_CONTENT_MUSIC_ERROR_WARNFILETYPE')));
            return false;
        }

        // What the file is, whatever the browser says it is
        if(function_exists('finfo_open') && ($info = finfo_open(FILEINFO_MIME_TYPE))){
            $type   = (string) finfo_file($info, $tmp);

            if($type !== '' && !preg_match('#^(audio|video)/#', $type)
                && !in_array($type, array('application/ogg', 'application/octet-stream'), true)){
                $this -> setError(Text::sprintf('PLG_CONTENT_MUSIC_ERROR_FILE', $name, Text::_('PLG_CONTENT_MUSIC_ERROR_WARNINVALID_MIME')));
                return false;
            }
        }

        $dir    = JPATH_ROOT . '/' . MusicHelper::DEFAULT_FOLDER;

        if(!is_dir($dir) && !Folder::create($dir)){
            $this -> setError(Text::_('PLG_CONTENT_MUSIC_ERROR_FOLDER'));
            return false;
        }

        if(!is_file($dir . '/index.html')){
            File::write($dir . '/index.html', '<!DOCTYPE html><title></title>');
        }

        $base   = $alias !== '' ? $alias : 'song';
        $new    = $base . '.' . $ext;
        $i      = 2;

        while(file_exists($dir . '/' . $new)){
            $new    = $base . '-' . $i++ . '.' . $ext;
        }

        // Files with PHP code inside are refused
        try{
            $safe   = InputFilter::isSafeFile(array('name' => $new, 'tmp_name' => $tmp))
                && File::upload($tmp, $dir . '/' . $new);
        }catch(\Throwable $e){
            $safe   = false;
        }

        if(!$safe){
            $this -> setError(Text::sprintf('PLG_CONTENT_MUSIC_ERROR_FILE', $name, Text::_('PLG_CONTENT_MUSIC_ERROR_UPLOAD')));
            return false;
        }

        return MusicHelper::DEFAULT_FOLDER . '/' . $new;
    }

    /**
     * Removes a stored file, unless another song uses it. The files of TZ Portfolio Plus are never removed.
     *
     * @param   string   $path    The stored path
     * @param   integer  $except  The id of the song that used the file
     * @param   boolean  $fresh   The file was uploaded in this request
     *
     * @return  void
     */
    protected function removeFile($path, $except = 0, $fresh = false){
        if(!MusicHelper::removable($path)){
            return;
        }

        if(!$fresh){
            foreach(MusicHelper::rows() as $row){
                if($row -> id !== (int) $except && in_array($path, $row -> value -> file_names, true)){
                    return;
                }
            }
        }

        $file   = JPATH_ROOT . '/' . $path;

        try{
            if(is_file($file)){
                File::delete($file);
            }
        }catch(\Throwable $e){
            // A file that cannot be removed must not stop the save or the delete
        }
    }
}
