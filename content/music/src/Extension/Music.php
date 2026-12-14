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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\MusicHelper;

defined('_JEXEC') or die;

/**
 * Music add-on: an article is an album, and its songs play in a player on the article page.
 * The songs are managed in the data manager of the add-on.
 */
class Music extends AddOn
{
    protected $autoloadLanguage = true;

    protected $data_manager     = array('addon_view' => 'songs');

    /**
     * The blocks of the add-on for the Layout Builder.
     */
    public function onAddContentType(){
        return array(
            (object) array(
                'text'  => Text::_('PLG_CONTENT_MUSIC_COUNT_SONG'),
                'value' => $this -> _name . ':countsong',
            ),
            (object) array(
                'text'  => Text::_('PLG_CONTENT_MUSIC_TITLE'),
                'value' => $this -> _name,
            ),
            (object) array(
                'text'  => Text::_('PLG_CONTENT_MUSIC_CUSTOM_LINK'),
                'value' => $this -> _name . ':customlink',
            ),
            (object) array(
                'text'  => Text::_('PLG_CONTENT_MUSIC_BACK'),
                'value' => $this -> _name . ':back',
            ),
        );
    }

    /**
     * The number of songs under an article in the listings and in the modules.
     */
    public function onAfterDisplayAdditionInfo($context, &$article, $params, $page = 0, $layout = 'default', $module = null){
        list($extension, $vName)    = array_pad(explode('.', (string) $context, 2), 2, '');

        if(!is_object($article) || empty($article -> id) || $vName == 'article'){
            return null;
        }

        // In a module the options given are those of the module: the choice made in the article goes on top
        $options    = MusicHelper::options($params, $article -> attribs ?? null);

        if(!(int) $options -> get('music_show_cat_countsong', 1) || !MusicHelper::songs($article -> id)){
            return null;
        }

        // Every listing uses the Article view of the add-on with its count layout
        return $this -> _getViewHtml('com_tz_portfolio.article', $article, $params, 'count');
    }

    public function onContentDisplayListView($context, &$article, $params, $page = 0, $layout = 'default', $module = null){}

    /**
     * The songs of the album in the article form.
     */
    public function onAddFormToArticleDescription($article = null){
        $position   = new \stdClass();

        $position -> title      = Text::_('PLG_CONTENT_MUSIC_TITLE');
        $position -> addon      = $this -> _name;
        $position -> group      = $this -> _type;
        $position -> position   = 'before_description';
        $position -> html       = '';

        $file   = COM_TZ_PORTFOLIO_ADDON_PATH . '/' . $this -> _type . '/' . $this -> _name . '/admin/forms/music.xml';
        $path   = AddonHelper::getLayoutPath($this -> _type, $this -> _name, 'admin');
        $xml    = is_file($file) ? simplexml_load_file($file) : false;

        if(!$xml || !$path || !is_file($path)){
            return $position;
        }

        // The songs to choose from
        $field  = $xml -> xpath('//field[@name="songs"]');

        if($field){
            foreach(MusicHelper::sort(MusicHelper::rows(), 'alpha') as $song){
                $title  = $song -> value -> title !== '' ? $song -> value -> title : '#' . $song -> id;

                if($song -> published !== 1){
                    $title .= ' [' . Text::_('JUNPUBLISHED') . ']';
                }

                $option = $field[0] -> addChild('option', htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
                $option -> addAttribute('value', (string) $song -> id);
            }
        }

        $form   = Factory::getContainer() -> get(FormFactoryInterface::class)
            -> createForm('com_tz_portfolio.article.music', array('control' => 'jform'));

        if(!$form -> load($xml, false)){
            return $position;
        }

        $songs  = array();

        if(is_object($article) && !empty($article -> id)){
            foreach(MusicHelper::songs($article -> id, 'alpha', false) as $song){
                $songs[]    = $song -> id;
            }
        }

        $form -> bind(array('content' => array('music' => array('songs' => $songs))));

        $this -> form   = $form;
        $this -> item   = $article;

        ob_start();
        require $path;
        $position -> html   = (string) ob_get_clean();

        return $position;
    }

    /**
     * Keeps the songs chosen in the article form.
     */
    public function onAddOnAfterSave($context, $article, $isNew, $data = array()){
        if(($context != 'com_tz_portfolio.article' && $context != 'com_tz_portfolio.form')
            || !is_object($article) || empty($article -> id)){
            return;
        }

        $posted = is_array($data) && isset($data['content']['music']) ? $data['content']['music']
            : ($this -> _myFormDataBeforeSave['content']['music'] ?? null);

        // Without the form of the add-on (a save from elsewhere) the songs stay as they are
        if(!is_array($posted) || empty($posted['present'])){
            return;
        }

        MusicHelper::assign($article -> id, MusicHelper::ids($posted['songs'] ?? array()));
    }

    // The songs are rows of their own: nothing is saved with the article
    public function onContentAfterSave($context, $data, $isnew){}

    /**
     * A deleted article is no longer the album of any song.
     */
    public function onContentAfterDelete($context, $table){
        if(($context == 'com_tz_portfolio.article' || $context == 'com_tz_portfolio.form')
            && is_object($table) && !empty($table -> id)){
            MusicHelper::assign($table -> id, array());
        }
    }
}
