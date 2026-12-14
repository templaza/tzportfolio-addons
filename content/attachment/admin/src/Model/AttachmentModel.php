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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Administrator\Model;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Application\ApplicationHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Database\ParameterType;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Helper\AttachmentHelper;

/**
 * Saving and deleting an attachment. The data controller of TZ Portfolio calls the model named
 * after the element of the record ("attachment").
 */
class AttachmentModel extends AttachModel
{
    /** The file a new upload replaced: removed once the record is saved */
    protected $obsolete = '';

    /**
     * Checks the form and builds the row to store. File name, size and downloads come from
     * the stored record and the upload only, never from the form.
     *
     * @param   array  $item  The row: id, extension_id, element, value
     * @param   array  $data  The posted form
     *
     * @return  array|false
     */
    public function prepareSaveData(array $item, array $data){
        AddonHelper::loadLanguage('attachment', 'content');

        $this -> obsolete   = '';

        $filter = InputFilter::getInstance();
        $table  = $this -> getTable();
        $exists = !empty($item['id']) && $table -> load((int) $item['id']);
        $value  = AttachmentHelper::value($exists ? $table -> value : null);

        $value -> title         = trim((string) $filter -> clean($data['title'] ?? '', 'string'));
        $value -> title_attrib  = trim((string) $filter -> clean($data['title_attrib'] ?? '', 'string'));

        if($value -> title === ''){
            $this -> setError(Text::sprintf('JLIB_FORM_VALIDATE_FIELD_REQUIRED', Text::_('JGLOBAL_TITLE')));

            return false;
        }

        $files  = Factory::getApplication() -> input -> files -> get('jform', array(), 'raw');
        $file   = is_array($files) && isset($files['file']) && is_array($files['file']) ? $files['file'] : null;

        if($file && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && (string) ($file['name'] ?? '') !== ''){
            $stored = $this -> upload($file);

            if(!$stored){
                return false;
            }

            $this -> obsolete       = $value -> file_name;
            $value -> file_name     = $stored['name'];
            $value -> file_type     = AttachmentHelper::mime($stored['name']);
            $value -> file_size     = $stored['size'];
        }

        if($value -> file_name === ''){
            $this -> setError(Text::_('PLG_CONTENT_ATTACHMENT_ERROR_NO_FILE'));

            return false;
        }

        $published  = (int) ($data['published'] ?? 1);

        $item['value']      = json_encode($value);
        $item['content_id'] = max(0, (int) ($data['content_id'] ?? 0));
        $item['published']  = in_array($published, array(0, 1), true) ? $published : 1;

        return $item;
    }

    /**
     * Called once the record is stored: the replaced file can go.
     */
    public function save($data){
        if($this -> obsolete !== ''){
            $this -> removeFile($this -> obsolete, (int) (is_array($data) ? ($data['id'] ?? 0) : 0));
            $this -> obsolete   = '';
        }

        return true;
    }

    /**
     * Called before a record is deleted: its file goes with it.
     *
     * @param   object  $table  The record
     *
     * @return  void
     */
    public function beforeDeleteData($table){
        if(is_object($table) && isset($table -> value)){
            $this -> removeFile(AttachmentHelper::value($table -> value) -> file_name, (int) ($table -> id ?? 0));
        }
    }

    /**
     * Stores an uploaded file in the folder of the attachments.
     *
     * @param   array  $file  name, tmp_name, error and size of the upload
     *
     * @return  array|false  The stored name and the size in kB
     */
    protected function upload(array $file){
        $params = AttachmentHelper::params();
        $name   = (string) ($file['name'] ?? '');
        $tmp    = (string) ($file['tmp_name'] ?? '');
        $error  = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $size   = (int) ($file['size'] ?? 0);
        $max    = AttachmentHelper::maxBytes($params -> get('file_size', 10));

        if($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || ($max && $size > $max)){
            $this -> setError(Text::_('PLG_CONTENT_ATTACHMENT_ERROR_WARNFILETOOLARGE'));

            return false;
        }

        if($error !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)){
            $this -> setError(Text::_('PLG_CONTENT_ATTACHMENT_ERROR_UPLOAD'));

            return false;
        }

        if(!AttachmentHelper::allowed($name, AttachmentHelper::types($params -> get('file_type', '')))){
            $this -> setError(Text::_('PLG_CONTENT_ATTACHMENT_ERROR_WARNFILETYPE'));

            return false;
        }

        $folder = AttachmentHelper::folder($params -> get('attachment_folder', ''));
        $dir    = JPATH_ROOT . '/' . $folder;

        if(!is_dir($dir) && !Folder::create($dir)){
            $this -> setError(Text::_('PLG_CONTENT_ATTACHMENT_ERROR_FOLDER'));

            return false;
        }

        if(!is_file($dir . '/index.html')){
            File::write($dir . '/index.html', '<!DOCTYPE html><title></title>');
        }

        // The files of the default folder are only sent by the add-on, which checks who may read the article
        if($folder === AttachmentHelper::DEFAULT_FOLDER && !is_file($dir . '/.htaccess')){
            File::write($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }

        $ext    = AttachmentHelper::extension($name);
        $base   = ApplicationHelper::stringURLSafe(pathinfo($name, PATHINFO_FILENAME));
        $base   = substr(trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $base), '-'), 0, 100);
        $base   = $base !== '' ? $base : 'file';
        $new    = $base . '.' . $ext;
        $i      = 1;

        while(file_exists($dir . '/' . $new)){
            $new    = $base . '_' . $i++ . '.' . $ext;
        }

        // Files with PHP code or a forbidden extension inside are refused
        try{
            $safe   = InputFilter::isSafeFile(array('name' => $name, 'tmp_name' => $tmp))
                && File::upload($tmp, $dir . '/' . $new);
        }catch(\Throwable $e){
            $safe   = false;
        }

        if(!$safe){
            $this -> setError(Text::_('PLG_CONTENT_ATTACHMENT_ERROR_UPLOAD'));

            return false;
        }

        return array('name' => $new, 'size' => round($size / 1024, 2));
    }

    /**
     * Removes a stored file, unless another attachment uses it.
     *
     * @param   string   $name    The stored file name
     * @param   integer  $except  The id of the record that used the file
     *
     * @return  void
     */
    protected function removeFile($name, $except = 0){
        $addon  = AttachmentHelper::addon();
        $file   = AttachmentHelper::file($name, AttachmentHelper::folder(AttachmentHelper::params() -> get('attachment_folder', '')));

        if($file === '' || !$addon){
            return;
        }

        // The files of TZ Portfolio Plus belong to that component: they are never removed
        $legacy = realpath(JPATH_ROOT . '/' . AttachmentHelper::LEGACY_FOLDER);

        if($legacy !== false && strpos($file, $legacy . DIRECTORY_SEPARATOR) === 0){
            return;
        }

        $db         = $this -> getDatabase();
        $addonId    = (int) $addon -> id;
        $element    = AttachmentHelper::ELEMENT;
        $query      = $db -> getQuery(true)
            -> select($db -> quoteName('value'))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = :element')
            -> where($db -> quoteName('id') . ' <> :id')
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':element', $element)
            -> bind(':id', $except, ParameterType::INTEGER);

        foreach((array) $db -> setQuery($query) -> loadColumn() as $value){
            if(AttachmentHelper::value($value) -> file_name === $name){
                return;
            }
        }

        try{
            File::delete($file);
        }catch(\Throwable $e){
            // A file that cannot be removed must not stop the save or the delete
        }
    }
}
