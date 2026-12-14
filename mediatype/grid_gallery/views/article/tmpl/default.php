<?php
/*------------------------------------------------------------------------

# Grid Gallery Addon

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
if ($params->get('mt_grid_gallery_show',1)) {
	if($item   = $this -> item) {
		if (isset($this->grid_gallery) && $gallery = $this->grid_gallery) {
            if (isset($gallery->data) && count($gallery->data)) {
                $gallerytype    =   $params->get('mt_grid_gallery_type','masonry');
                $titleposition  =   $params->get('mt_grid_image_title_position','under_image');
	            echo '<div class="tz_portfolio_plus_grid_gallery '.$gallerytype.'-container">';
                for ($i = 0; $i<count($gallery -> data); $i++) {
                    $image      =   $gallery->data[$i];
	                jimport('joomla.filesystem.file');
	                $image_size =   $params->get('mt_grid_gallery_size','o');
	                if ($image_size != 'o') {
		                $thumb  =   'images/tz_portfolio_plus/grid_gallery/'.$item->id.'/resize/'
			                . File::stripExt($image)
			                . '_' . $image_size . '.' . File::getExt($image);
	                } else {
		                $thumb  =   'images/tz_portfolio_plus/grid_gallery/'.$item -> id.'/'.$image;
	                }

	                ?>
                    <div class="gallery-listing element" data-date data-hits data-title>
                        <div class="gallery-inner">
                            <div class="gallery-image">
                                <a class="gallery-title" data-thumb="<?php echo JUri::root().$thumb; ?>" data-id="grid<?php echo $i; ?>" href="<?php echo 'images/tz_portfolio_plus/grid_gallery/'.$item -> id.'/'.$image; ?>">
                                    <?php if (isset($gallery->title) && $gallery->title[$i] && $titleposition == 'on_overlay') : ?>
                                        <h5 class="image-caption on_overlay"><?php echo $gallery->title[$i]; ?></h5>
                                    <?php endif; ?>
                                    <i class="tps tp-search"></i>
                                </a>
                                <img src="<?php echo $thumb; ?>" />
                            </div>
                            <?php if (isset($gallery->title) && $gallery->title[$i] && $titleposition == 'under_image') : ?>
                                <h5 class="image-caption under_image"><?php echo $gallery->title[$i]; ?></h5>
                            <?php endif; ?>
                        </div>
                    </div>
	                <?php
                }
                echo '</div>';
            }
		}
	}
}
