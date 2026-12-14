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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Flipbook_gallery\Site\View\Article;

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Flipbook_gallery\Site\Helper\GalleryHelper;

/**
 * Shows the flipbook gallery of an article, and its featured image in the related articles.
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

        $related    = $this -> getLayout() === 'related';
        $show       = $related ? $this -> params -> get('mt_flipbook_gallery_related_show_image', 1)
            : $this -> params -> get('mt_flipbook_gallery_show', 1);

        if($this -> item && isset($this -> item -> media -> flipbook_gallery) && $show){
            $this -> gallery    = GalleryHelper::prepare($this -> item -> media -> flipbook_gallery, $this -> item -> id,
                $this -> params -> get($related ? 'mt_flipbook_gallery_related_size' : 'mt_flipbook_gallery_size', 'o'));
        }

        if($this -> gallery){
            GalleryHelper::useAssets(!$related);

            if(!$related){
                // The featured image is the image of the article when it is shared
                Factory::getApplication() -> getDocument()
                    -> setMetaData('og:image', $this -> gallery -> featured -> url, 'property');
            }
        }

        parent::display($tpl);
    }
}
