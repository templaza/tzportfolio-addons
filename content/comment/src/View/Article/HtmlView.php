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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Comment\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Comment\Site\Helper\CommentHelper;

/**
 * Shows the comments of an article (layout default) or the number of its comments (layout count).
 */
class HtmlView extends BaseHtmlView
{
    protected $item         = null;
    protected $params       = null;
    protected $type         = '';
    protected $shortname    = '';
    protected $identifier   = '';
    protected $url          = '';
    protected $count        = null;
    protected $comments     = null;

    public function display($tpl = null){
        $this -> item       = $this -> get('Item');
        $this -> params     = $this -> get('State') -> get('params');
        $this -> type       = '';
        $this -> count      = null;
        $this -> comments   = null;

        if($this -> item && $this -> params && !empty($this -> item -> id)){
            $this -> type   = CommentHelper::type($this -> params);
            $count          = $this -> getLayout() == 'count';
            $doc            = Factory::getApplication() -> getDocument();
            $wa             = $doc -> getWebAssetManager();

            if($this -> type == 'disqus'){
                $this -> shortname  = CommentHelper::shortname($this -> params -> get('disqus_subdomain', ''));
                $this -> identifier = CommentHelper::identifier($this -> shortname, $this -> item -> id);
                $this -> url        = CommentHelper::url($this -> item);

                if($this -> shortname === '' || $this -> url === ''){
                    $this -> type   = '';
                }elseif($count){
                    // The script of Disqus that fills in every number of the page
                    if(!$wa -> assetExists('script', 'tzportfolio.content.comment.disqus-count')){
                        $wa -> registerScript('tzportfolio.content.comment.disqus-count',
                            'https://' . $this -> shortname . '.disqus.com/count.js', array(),
                            array('id' => 'dsq-count-scr', 'async' => true));
                    }
                    $wa -> useScript('tzportfolio.content.comment.disqus-count');
                }else{
                    $doc -> addScriptOptions('tzportfolio.comment.disqus', array(
                        'shortname'     => $this -> shortname,
                        'url'           => $this -> url,
                        'identifier'    => $this -> identifier,
                    ));

                    if(!$wa -> assetExists('script', 'tzportfolio.content.comment.disqus')){
                        $wa -> registerScript('tzportfolio.content.comment.disqus', TZ_PortfolioUri::root()
                            . '/add-ons/content/comment/js/disqus.js', array('version' => 'auto'),
                            array('defer' => true), array('core'));
                    }
                    $wa -> useScript('tzportfolio.content.comment.disqus');
                }
            }elseif($this -> type !== ''){
                if($count){
                    $this -> count      = CommentHelper::count($this -> type, $this -> item);
                }else{
                    $this -> comments   = CommentHelper::comments($this -> type, 'com_tz_portfolio.article',
                        $this -> item, $this -> params);
                }
            }
        }

        parent::display($tpl);
    }
}
