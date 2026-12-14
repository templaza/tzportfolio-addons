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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\View\Article;

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;
use TemPlaza\Component\TZ_Portfolio\AddOn\Content\Attachment\Site\Helper\AttachmentHelper;

/**
 * Shows the attachments of an article.
 */
class HtmlView extends BaseHtmlView
{
    protected $item         = null;
    protected $params       = null;
    protected $attachments  = array();
    protected $showHits     = true;
    protected $showIcon     = true;

    public function display($tpl = null){
        $this -> item           = $this -> get('Item');
        $this -> params         = $this -> get('State') -> get('params');
        $this -> attachments    = array();

        if($this -> item && !empty($this -> item -> id)){
            $options    = clone AttachmentHelper::params();

            if($this -> params instanceof Registry){
                $options -> merge($this -> params);
            }

            $this -> showHits       = (bool) (int) $options -> get('attachment_show_hit', 1);
            $this -> showIcon       = (bool) (int) $options -> get('attachment_show_icon', 1);
            $this -> attachments    = AttachmentHelper::items($this -> item -> id);

            foreach($this -> attachments as $attachment){
                $attachment -> link = AttachmentHelper::link($attachment -> id);
            }

            if($this -> attachments){
                $wa = Factory::getApplication() -> getDocument() -> getWebAssetManager();

                if(!$wa -> assetExists('style', 'tzportfolio.content.attachment')){
                    $wa -> registerStyle('tzportfolio.content.attachment', TZ_PortfolioUri::root()
                        . '/add-ons/content/attachment/css/attachment.css', array('version' => 'auto'));
                }

                $wa -> useStyle('tzportfolio.content.attachment');
            }
        }

        parent::display($tpl);
    }
}
