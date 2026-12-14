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

namespace TemPlaza\Component\TZ_Portfolio\AddOn\Content\Googlemap\Extension;

use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\AddOn\AddOn;

defined('_JEXEC') or die;

/**
 * Google Map add-on: a map and an address line for the article page.
 */
class Googlemap extends AddOn
{
    protected $autoloadLanguage = true;

    /**
     * The two blocks of the Layout Builder: the address line and the map.
     *
     * @return  array
     */
    public function onAddContentType(){
        return array(
            (object) array(
                'text'  => Text::_('PLG_CONTENT_GOOGLEMAP_MAPTITLE_TITLE'),
                'value' => $this -> _name . ':maptitle',
            ),
            (object) array(
                'text'  => Text::_('PLG_CONTENT_GOOGLEMAP_TITLE'),
                'value' => $this -> _name,
            ),
        );
    }
}
