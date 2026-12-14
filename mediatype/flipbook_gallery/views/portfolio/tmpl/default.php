<?php
/*------------------------------------------------------------------------

# Flipbook Gallery Addon

# ------------------------------------------------------------------------

# author    Sonny

# copyright Copyright (C) 2019 templaza.com. All Rights Reserved.

# @license - http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL

# Websites: http://www.tzportfolio.com

# Technical Support:  Forum - https://www.tzportfolio.com/help/forum.html

-------------------------------------------------------------------------*/

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Filesystem\File;

$params = $this->params;
if($params -> get('mt_cat_flipbook_gallery_show',1)):
    if($item   = $this -> item) {
        if (isset($this->flipbook_gallery) && ($flipbook_gallery = $this->flipbook_gallery) && isset($flipbook_gallery->data) && count($flipbook_gallery->data)) {
            if ($flipbook_gallery->featured) {
                $image  =   $flipbook_gallery->featured;
            } else {
                $image  =   $flipbook_gallery->data[0];
            }
	        jimport('joomla.filesystem.file');
	        $image_size =   $params->get('mt_cat_flipbook_gallery_size','o');
	        if ($image_size != 'o') {
		        $image  =   'images/tz_portfolio_plus/flipbook_gallery/'.$item->id.'/resize/'
			        . File::stripExt($image)
			        . '_' . $image_size . '.' . File::getExt($image);
	        } else {
		        $image  =   'images/tz_portfolio_plus/flipbook_gallery/'.$item -> id.'/'.$image;
	        }

?>
<div class="tz_portfolio_plus_flipbook_gallery">
    <a href="<?php echo $item -> link;?>">
        <img src="<?php echo JURI::root().$image;?>"
             alt="<?php echo $item -> title; ?>"
             title="<?php echo $item -> title; ?>"
             itemprop="thumbnailUrl"/>
    </a>
</div>
<?php
        }
    }
endif;?>