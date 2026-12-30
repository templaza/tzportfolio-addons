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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\MusicHelper;

/**
 * The player of an album (layout default), the number of its songs (countsong on the article page,
 * count in a listing), its custom links (customlink) and the back button (back).
 */
class HtmlView extends BaseHtmlView
{
    protected static $instance  = 0;

    protected $item     = null;
    protected $params   = null;
    protected $options  = null;
    protected $songs    = array();
    protected $tracks   = array();
    protected $links    = array();
    protected $blockId  = '';
    /** Whether this is the page with all songs, and the number of the song it opens at */
    protected $book     = false;
    protected $start    = 0;

    public function display($tpl = null){
        $this -> item       = $this -> get('Item');
        $this -> params     = $this -> get('State') -> get('params');
        $this -> songs      = array();
        $this -> tracks     = array();
        $this -> links      = array();

        $item   = $this -> item;
        $layout = $this -> getLayout();

        // The options of the add-on, then those given to the view, then those of the article
        $this -> options    = MusicHelper::options($this -> params,
            is_object($item) && isset($item -> params) && $item -> params instanceof Registry ? $item -> params : null,
            is_object($item) && isset($item -> attribs) && is_string($item -> attribs) ? $item -> attribs : null);

        if($item && !empty($item -> id)){
            $this -> songs  = MusicHelper::songs($item -> id, (string) $this -> options -> get('music_order', 'rdate'));

            if($layout == 'default' && (int) $this -> options -> get('music_show_article', 1)){
                $this -> tracks = MusicHelper::tracks($this -> songs);
            }elseif($layout == 'customlink'){
                $this -> links  = MusicHelper::links($this -> options -> get('music_custom_link'));
            }
        }

        $this -> blockId    = 'tz-music-' . (int) ($item -> id ?? 0) . '-' . ++self::$instance;

        $this -> assets();
        $this -> useAssets($this -> tracks || $layout == 'back',
            $this -> tracks || $this -> links || $layout == 'back' || $layout == 'count' || $layout == 'countsong');

        return $this -> render($tpl);
    }

    /**
     * Makes the style and the script of the add-on known to the page.
     *
     * @return  void
     */
    protected function assets(){
        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();
        $base   = TZ_PortfolioUri::root() . '/add-ons/content/music';

        if(!$wa -> assetExists('style', 'tzportfolio.content.music')){
            $wa -> registerStyle('tzportfolio.content.music', $base . '/css/music.css', array('version' => 'auto'));
            $wa -> registerScript('tzportfolio.content.music', $base . '/js/music.js', array('version' => 'auto'),
                array('defer' => true));
        }
    }

    /**
     * Loads them.
     *
     * @param   boolean  $script  The script
     * @param   boolean  $style   The style; with the script when left out
     *
     * @return  void
     */
    protected function useAssets($script, $style = null){
        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();

        if($style ?? $script){
            $wa -> useStyle('tzportfolio.content.music');
        }
        if($script){
            $wa -> useScript('tzportfolio.content.music');
        }
    }

    /**
     * Shows the layout.
     */
    protected function render($tpl = null){
        return parent::display($tpl);
    }
}
