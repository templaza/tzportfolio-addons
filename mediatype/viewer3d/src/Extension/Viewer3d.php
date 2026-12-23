<?php
/*------------------------------------------------------------------------

# TZ Portfolio Extension

# ------------------------------------------------------------------------

# Author:    TemPlaza

# Copyright: Copyright (C) 2026 TZ Portfolio.com. All Rights Reserved.

# @License - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Website: https://tzportfolio.com

# Technical Support:  https://github.com/templaza/tzportfolio-addons/issues

-------------------------------------------------------------------------*/

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Extension;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Site\Helper\ViewerHelper;

/**
 * Media type for 3D models, 360 degree panoramas and turntable photos.
 */
class Viewer3d extends AddOn
{
    protected $autoloadLanguage = true;

    /**
     * The viewer is on the page of the project. Everywhere else the main image is shown, by the media type Image
     * with its own options, so a list looks the same whatever media type its projects have.
     */
    public function onContentDisplayMediaType($context, &$article, $params, $page = 0, $layout = null)
    {
        if (!$article || ($article->type ?? '') !== $this->_name) {
            return;
        }

        if ($context === 'com_tz_portfolio.article' && $layout !== 'related') {
            return parent::onContentDisplayMediaType($context, $article, $params, $page, $layout);
        }

        $viewer = ViewerHelper::prepare($article->media->{$this->_name} ?? null);
        $image  = AddonHelper::getInstance('mediatype', 'image');
        $html   = '';

        if ($image && ViewerHelper::poster($article->media ?? null)) {
            $copy       = clone $article;
            $copy->type = 'image';
            $html       = trim((string) $image->onContentDisplayMediaType($context, $copy, $params, $page, $layout));

            // The options of the media type Image hide it here
            if ($html === '') {
                return;
            }
        }

        return $viewer ? ViewerHelper::listing($viewer, $html, $article) : $html;
    }
}
