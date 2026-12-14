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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Social\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Social\Site\Helper\SocialHelper;

/**
 * Shows the links to share the article.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $links    = array();

    public function display($tpl = null){
        $this -> item   = $this -> get('Item');
        $this -> params = $this -> get('State') -> get('params');
        $this -> links  = array();

        if($this -> item && $this -> params){
            $doc    = Factory::getApplication() -> getDocument();
            $url    = $this -> item -> fullLink ?? ($this -> item -> link ?? '');
            $image  = method_exists($doc, 'getMetaData') ? (string) $doc -> getMetaData('og:image', 'property') : '';

            $this -> links  = SocialHelper::links($this -> params, $url, $this -> item -> title ?? '', $image);

            if($this -> links){
                $wa = $doc -> getWebAssetManager();

                if(!$wa -> assetExists('style', 'tzportfolio.content.social')){
                    $wa -> registerStyle('tzportfolio.content.social', TZ_PortfolioUri::root()
                        . '/add-ons/content/social/css/social.css', array('version' => 'auto'));
                }
                $wa -> useStyle('tzportfolio.content.social');
            }
        }

        parent::display($tpl);
    }
}
