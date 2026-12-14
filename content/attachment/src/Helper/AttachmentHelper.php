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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Helper;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

/**
 * The files of the Attachment add-on: where they are kept, which files may be uploaded,
 * and reading the attachments of an article.
 *
 * An attachment is a row in #__tz_portfolio_addon_data with the element "attachment" and the value
 * {"title","title_attrib","file_name","file_type","file_size" (kB),"hits"}.
 */
class AttachmentHelper
{
    const ELEMENT           = 'attachment';

    const DEFAULT_FOLDER    = 'media/tz_portfolio/attachment';

    /** The folder of TZ Portfolio Plus: files moved from it are still found */
    const LEGACY_FOLDER     = 'media/tz_portfolio_plus/attachment';

    const DEFAULT_TYPES     = 'bmp,csv,doc,docx,gif,ico,jpg,jpeg,odg,odp,ods,odt,pdf,png,ppt,pptx,txt,webp,xcf,xls,xlsx,zip';

    /** Never uploaded, whatever the option says: files a server or a browser could run */
    const FORBIDDEN_TYPES   = array('php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar', 'phps', 'cgi', 'pl',
        'py', 'rb', 'sh', 'bash', 'asp', 'aspx', 'jsp', 'exe', 'com', 'bat', 'cmd', 'msi', 'dll', 'scr', 'vbs', 'js', 'mjs',
        'htm', 'html', 'xhtml', 'shtml', 'svg', 'svgz', 'swf', 'htaccess', 'htpasswd', 'ini', 'config');

    const MIME_TYPES        = array(
        'bmp' => 'image/bmp', 'gif' => 'image/gif', 'ico' => 'image/x-icon', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png', 'webp' => 'image/webp', 'xcf' => 'image/x-xcf',
        'csv' => 'text/csv', 'txt' => 'text/plain', 'rtf' => 'application/rtf', 'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'odg' => 'application/vnd.oasis.opendocument.graphics', 'odp' => 'application/vnd.oasis.opendocument.presentation',
        'ods' => 'application/vnd.oasis.opendocument.spreadsheet', 'odt' => 'application/vnd.oasis.opendocument.text',
        'zip' => 'application/zip', 'rar' => 'application/vnd.rar', '7z' => 'application/x-7z-compressed',
        'gz' => 'application/gzip', 'tar' => 'application/x-tar',
        'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg', 'mp4' => 'video/mp4', 'webm' => 'video/webm',
        'mov' => 'video/quicktime',
    );

    /**
     * The add-on.
     *
     * @return  object|null
     */
    public static function addon(){
        $addon  = AddonHelper::getPlugin('content', 'attachment');

        return is_object($addon) && !empty($addon -> id) ? $addon : null;
    }

    /**
     * The options of the add-on.
     *
     * @return  Registry
     */
    public static function params(){
        $addon  = self::addon();

        if($addon && isset($addon -> params)){
            return $addon -> params instanceof Registry ? $addon -> params : new Registry($addon -> params);
        }

        return new Registry();
    }

    /**
     * The folder of the attachments, relative to the site: the option when it is a folder inside
     * the site, or the default folder.
     *
     * @param   mixed  $option  The value of the option
     *
     * @return  string  With forward slashes and no slash at either end
     */
    public static function folder($option){
        $folder = trim(str_replace('\\', '/', is_string($option) ? $option : ''));
        $folder = trim(preg_replace('#/+#', '/', $folder), '/');

        if($folder === '' || !preg_match('#^[A-Za-z0-9._ /-]+$#', $folder)){
            return self::DEFAULT_FOLDER;
        }

        foreach(explode('/', $folder) as $part){
            // No way up, no hidden folders
            if($part === '' || $part[0] === '.' || trim($part) !== $part){
                return self::DEFAULT_FOLDER;
            }
        }

        // The folders of the site itself are not for uploads
        $first  = strtolower(explode('/', $folder)[0]);

        if(in_array($first, array('administrator', 'api', 'cache', 'cli', 'components', 'includes', 'language', 'layouts',
            'libraries', 'modules', 'plugins', 'templates', 'tmp'), true)){
            return self::DEFAULT_FOLDER;
        }

        return $folder;
    }

    /**
     * The file extensions that may be uploaded.
     *
     * @param   mixed  $option  The value of the option (comma separated)
     *
     * @return  string[]  Lower case
     */
    public static function types($option){
        $option = is_string($option) && trim($option) !== '' ? $option : self::DEFAULT_TYPES;
        $types  = array();

        foreach(explode(',', strtolower($option)) as $type){
            $type   = trim($type, " \t\n\r.");

            if($type !== '' && preg_match('/^[a-z0-9]{1,10}$/', $type) && !in_array($type, self::FORBIDDEN_TYPES, true)){
                $types[$type]   = $type;
            }
        }

        return array_values($types);
    }

    /**
     * The largest upload in bytes. Zero is no limit.
     *
     * @param   mixed  $option  The value of the option (megabytes)
     *
     * @return  integer
     */
    public static function maxBytes($option){
        $size   = is_numeric($option) ? (float) $option : 10;

        return $size > 0 ? (int) round($size * 1024 * 1024) : 0;
    }

    /**
     * The extension of a file name, lower case.
     *
     * @return  string
     */
    public static function extension($name){
        return strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
    }

    /**
     * Whether a file name may be uploaded: an allowed extension, and no forbidden extension
     * anywhere in the name (file.php.jpg).
     *
     * @param   string    $name   The name of the file
     * @param   string[]  $types  The allowed extensions
     *
     * @return  boolean
     */
    public static function allowed($name, array $types){
        $name   = (string) $name;
        $parts  = explode('.', strtolower($name));

        if(count($parts) < 2 || strpos($name, "\0") !== false || $parts[0] === ''){
            return false;
        }

        $ext    = array_pop($parts);

        if(!in_array($ext, $types, true) || in_array($ext, self::FORBIDDEN_TYPES, true)){
            return false;
        }

        array_shift($parts);

        foreach($parts as $part){
            if(in_array($part, self::FORBIDDEN_TYPES, true)){
                return false;
            }
        }

        return true;
    }

    /**
     * The content type of a file, from its extension.
     *
     * @return  string
     */
    public static function mime($name){
        $ext    = self::extension($name);

        return self::MIME_TYPES[$ext] ?? 'application/octet-stream';
    }

    /**
     * The path of a stored file. Only a plain file name is accepted.
     *
     * @param   mixed   $name    The stored file name
     * @param   string  $folder  The folder of the attachments, relative to the site
     * @param   string  $root    The folder of the site
     *
     * @return  string  The path, or an empty string when there is no such file
     */
    public static function file($name, $folder, $root = JPATH_ROOT){
        if(!is_string($name) || !preg_match('/^[A-Za-z0-9_-][A-Za-z0-9._-]*$/', $name) || strpos($name, '..') !== false){
            return '';
        }

        foreach(array_unique(array($folder, self::DEFAULT_FOLDER, self::LEGACY_FOLDER)) as $dir){
            $base   = realpath($root . '/' . $dir);
            $path   = $base !== false ? realpath($base . '/' . $name) : false;

            if($path !== false && is_file($path) && strpos($path, $base . DIRECTORY_SEPARATOR) === 0){
                return $path;
            }
        }

        return '';
    }

    /**
     * The values of an attachment, cleaned.
     *
     * @param   mixed  $value  The value of the row (JSON, object or array)
     *
     * @return  object
     */
    public static function value($value){
        if(is_string($value)){
            $value  = json_decode($value);
        }

        $value  = is_array($value) ? (object) $value : (is_object($value) ? $value : new \stdClass());
        $text   = static function($key) use ($value){
            return isset($value -> $key) && is_scalar($value -> $key) ? trim((string) $value -> $key) : '';
        };

        $name   = $text('file_name');
        $name   = preg_match('/^[A-Za-z0-9_-][A-Za-z0-9._-]*$/', $name) && strpos($name, '..') === false ? $name : '';

        return (object) array(
            'title'         => $text('title'),
            'title_attrib'  => $text('title_attrib'),
            'file_name'     => $name,
            'file_type'     => $name !== '' ? self::mime($name) : '',
            'file_size'     => is_numeric($text('file_size')) ? max(0, round((float) $text('file_size'), 2)) : 0,
            'hits'          => max(0, (int) $text('hits')),
        );
    }

    /**
     * A size in kB as text.
     *
     * @param   float  $kb  The size in kB
     *
     * @return  string
     */
    public static function size($kb){
        $kb = (float) $kb;

        if($kb <= 0){
            return '';
        }

        return $kb >= 1024 ? round($kb / 1024, 1) . ' MB' : ($kb >= 10 ? round($kb) : round($kb, 1)) . ' kB';
    }

    /**
     * Puts attachments in the order of the option.
     *
     * @param   object[]  $items  The attachments (id, ordering, value)
     * @param   string    $order  rid, id, alpha, ralpha, hits, rhits or ordering
     *
     * @return  object[]
     */
    public static function sort(array $items, $order){
        usort($items, static function($a, $b) use ($order){
            switch($order){
                case 'id':
                    return $a -> id <=> $b -> id;
                case 'alpha':
                    return strcasecmp($a -> value -> title, $b -> value -> title) ?: ($a -> id <=> $b -> id);
                case 'ralpha':
                    return strcasecmp($b -> value -> title, $a -> value -> title) ?: ($a -> id <=> $b -> id);
                case 'hits':
                    return ($b -> value -> hits <=> $a -> value -> hits) ?: ($a -> id <=> $b -> id);
                case 'rhits':
                    return ($a -> value -> hits <=> $b -> value -> hits) ?: ($a -> id <=> $b -> id);
                case 'ordering':
                    return ($a -> ordering <=> $b -> ordering) ?: ($a -> id <=> $b -> id);
                default:
                    return $b -> id <=> $a -> id;
            }
        });

        return $items;
    }

    /**
     * The published attachments of an article that have a file.
     *
     * @param   integer  $articleId  The id of the article
     *
     * @return  object[]  id, content_id, ordering, value
     */
    public static function items($articleId){
        $articleId  = (int) $articleId;
        $addon      = self::addon();

        if($articleId < 1 || !$addon){
            return array();
        }

        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $addonId    = (int) $addon -> id;
        $element    = self::ELEMENT;
        $query      = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'content_id', 'ordering', 'value')))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = :element')
            -> where($db -> quoteName('content_id') . ' = :id')
            -> where($db -> quoteName('published') . ' = 1')
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':element', $element)
            -> bind(':id', $articleId, ParameterType::INTEGER);

        $items  = array();

        foreach((array) $db -> setQuery($query) -> loadObjectList() as $row){
            $row -> id          = (int) $row -> id;
            $row -> content_id  = (int) $row -> content_id;
            $row -> ordering    = (int) $row -> ordering;
            $row -> value       = self::value($row -> value);

            if($row -> value -> file_name !== ''){
                $items[]    = $row;
            }
        }

        return self::sort($items, (string) self::params() -> get('attachment_orderby', 'rid'));
    }

    /**
     * One published attachment.
     *
     * @param   integer  $id  The id of the row
     *
     * @return  object|null  id, content_id, value
     */
    public static function item($id){
        $id     = (int) $id;
        $addon  = self::addon();

        if($id < 1 || !$addon){
            return null;
        }

        $db         = Factory::getContainer() -> get(DatabaseInterface::class);
        $addonId    = (int) $addon -> id;
        $element    = self::ELEMENT;
        $query      = $db -> getQuery(true)
            -> select($db -> quoteName(array('id', 'content_id', 'value')))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('id') . ' = :id')
            -> where($db -> quoteName('extension_id') . ' = :addon')
            -> where($db -> quoteName('element') . ' = :element')
            -> where($db -> quoteName('published') . ' = 1')
            -> bind(':id', $id, ParameterType::INTEGER)
            -> bind(':addon', $addonId, ParameterType::INTEGER)
            -> bind(':element', $element);

        $row    = $db -> setQuery($query, 0, 1) -> loadObject();

        if(!$row){
            return null;
        }

        $row -> id          = (int) $row -> id;
        $row -> content_id  = (int) $row -> content_id;
        $row -> value       = self::value($row -> value);

        return $row;
    }

    /**
     * Whether the current visitor may read an article: it is published and in an access level of the visitor.
     *
     * @param   integer  $articleId  The id of the article
     *
     * @return  boolean
     */
    public static function canRead($articleId){
        $articleId  = (int) $articleId;

        if($articleId < 1){
            return false;
        }

        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName(array('state', 'access', 'publish_up', 'publish_down')))
            -> from($db -> quoteName('#__tz_portfolio_content'))
            -> where($db -> quoteName('id') . ' = :id')
            -> bind(':id', $articleId, ParameterType::INTEGER);

        $article    = $db -> setQuery($query, 0, 1) -> loadObject();

        if(!$article || (int) $article -> state !== 1){
            return false;
        }

        $now    = Factory::getDate() -> toSql();
        $null   = $db -> getNullDate();

        foreach(array('publish_up' => 1, 'publish_down' => -1) as $key => $sign){
            $date   = $article -> $key;

            if($date && $date != $null && substr($date, 0, 4) != '0000' && strcmp($date, $now) * $sign > 0){
                return false;
            }
        }

        $user   = Factory::getApplication() -> getIdentity();
        $levels = $user ? $user -> getAuthorisedViewLevels() : array(1);

        return in_array((int) $article -> access, array_map('intval', $levels), true);
    }

    /**
     * Counts one download.
     *
     * @param   integer  $id  The id of the row
     *
     * @return  void
     */
    public static function hit($id){
        $id     = (int) $id;
        $db     = Factory::getContainer() -> get(DatabaseInterface::class);
        $query  = $db -> getQuery(true)
            -> select($db -> quoteName('value'))
            -> from($db -> quoteName('#__tz_portfolio_addon_data'))
            -> where($db -> quoteName('id') . ' = :id')
            -> bind(':id', $id, ParameterType::INTEGER);

        $value  = json_decode((string) $db -> setQuery($query, 0, 1) -> loadResult());

        if(!is_object($value)){
            return;
        }

        $value -> hits  = max(0, (int) ($value -> hits ?? 0)) + 1;
        $json           = json_encode($value);
        $query          = $db -> getQuery(true)
            -> update($db -> quoteName('#__tz_portfolio_addon_data'))
            -> set($db -> quoteName('value') . ' = :value')
            -> where($db -> quoteName('id') . ' = :id')
            -> bind(':value', $json)
            -> bind(':id', $id, ParameterType::INTEGER);

        $db -> setQuery($query) -> execute();
    }

    /**
     * The address that downloads an attachment.
     *
     * @param   integer  $id  The id of the row
     *
     * @return  string
     */
    public static function link($id){
        $addon  = self::addon();

        return \Joomla\CMS\Uri\Uri::root(true) . '/index.php?option=com_tz_portfolio&view=addon&addon_id='
            . ($addon ? (int) $addon -> id : 0) . '&addon_task=attachment.download&addon_data_id=' . (int) $id;
    }
}
