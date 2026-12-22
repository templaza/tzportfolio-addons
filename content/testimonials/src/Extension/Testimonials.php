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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Testimonials\Extension;

defined('_JEXEC') or die;

use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

/**
 * Testimonials add-on: what clients say about projects. The testimonials are managed in the
 * data manager, and one testimonial can belong to several articles.
 */
class Testimonials extends AddOn
{
    protected $autoloadLanguage = true;

    protected $data_manager     = ['addon_view' => 'testimonials'];

    // There is no data to save or delete with an article
    public function onContentAfterSave($context, $data, $isnew)
    {
    }

    public function onContentAfterDelete($context, $table)
    {
    }
}
