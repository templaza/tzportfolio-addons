<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

# Family website: http://www.templaza.com

# Family Support: Forum - https://www.templaza.com/Forums.html

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper;
namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\View\Songbook;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\Helper\MusicHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Music\Site\View\Article\HtmlView as ArticleView;

/**
 * A page with every song that has words: the player of an album with the words beside it.
 */
class HtmlView extends ArticleView
{
    protected $heading  = '';
    protected $text     = '';

    public function display($tpl = null){
        $app    = Factory::getApplication();
        $params = $app -> getParams();
        $active = $app -> getMenu() -> getActive();
        $own    = $active && ($active -> query['addon_view'] ?? '') === 'songbook';
        $title  = $own ? (string) $params -> get('page_title', $active -> title) : Text::_('PLG_CONTENT_MUSIC_SONGBOOK');
        $layer  = new Registry();

        // Only the options of this view, and only those that are set
        foreach($own ? $active -> getParams() -> toArray() : array() as $name => $value){
            if(strpos($name, 'music_') === 0 && $value !== ''){
                $layer -> set($name, $value);
            }
        }

        $this -> options    = MusicHelper::options($layer);
        $this -> options -> set('music_show_lyrics', 1);
        $this -> tracks     = MusicHelper::tracks(MusicHelper::songbook(
            $own ? (array) $params -> get('songbook_catid', array()) : array(), (string) $layer -> get('music_order', 'alpha')));
        $this -> text       = $own ? trim((string) $params -> get('songbook_text', '')) : '';
        $this -> heading    = !$own || (int) $params -> get('show_page_heading', 1)
            ? (string) ($own ? ($params -> get('page_heading') ?: $title) : $title) : '';
        $this -> book       = true;
        $this -> blockId    = 'tz-music-songbook-' . ++self::$instance;

        // ?song=alias opens the book at this song
        $song   = $app -> input -> getCmd('song', '');

        foreach($this -> tracks as $i => $track){
            if($song !== '' && $track['alias'] === $song){
                $this -> start  = $i;
            }
        }

        $this -> setDocumentTitle($title);

        if($own && $params -> get('menu-meta_description')){
            $this -> getDocument() -> setDescription($params -> get('menu-meta_description'));
        }

        $this -> assets();
        $this -> useAssets((bool) $this -> tracks);

        return $this -> render($tpl);
    }
}
