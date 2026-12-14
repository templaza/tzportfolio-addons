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

        $wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();
        $base   = TZ_PortfolioUri::root() . '/add-ons/content/music';

        if(!$wa -> assetExists('style', 'tzportfolio.content.music')){
            $wa -> registerStyle('tzportfolio.content.music', $base . '/css/music.css', array('version' => 'auto'));
            $wa -> registerScript('tzportfolio.content.music', $base . '/js/music.js', array('version' => 'auto'),
                array('defer' => true));
        }

        if($this -> tracks || $this -> links || $layout == 'back' || $layout == 'count' || $layout == 'countsong'){
            $wa -> useStyle('tzportfolio.content.music');
        }
        if($this -> tracks || $layout == 'back'){
            $wa -> useScript('tzportfolio.content.music');
        }

        parent::display($tpl);
    }
}
