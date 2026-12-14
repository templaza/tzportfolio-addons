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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Flipbook_gallery\Site\View\Portfolio;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Flipbook_gallery\Site\Helper\GalleryHelper;

/**
 * Shows the featured image of an article's flipbook gallery in a listing.
 */
class HtmlView extends BaseHtmlView
{
    protected $item     = null;
    protected $params   = null;
    protected $gallery  = null;

    public function display($tpl = null){
        $model  = $this -> getModel();

        $this -> params     = $model -> getState('params');
        $this -> item       = $model -> getItem();
        $this -> gallery    = null;

        if($this -> item && isset($this -> item -> media -> flipbook_gallery) && $this -> params -> get('mt_cat_flipbook_gallery_show', 1)){
            $this -> gallery    = GalleryHelper::prepare($this -> item -> media -> flipbook_gallery, $this -> item -> id,
                $this -> params -> get('mt_cat_flipbook_gallery_size', 'o'));
        }

        if($this -> gallery){
            GalleryHelper::useAssets();
        }

        parent::display($tpl);
    }
}
