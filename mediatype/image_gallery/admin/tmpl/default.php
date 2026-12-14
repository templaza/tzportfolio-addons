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

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Filesystem\File;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\Helper\AddonHelper;

$image_gallery   = null;
if($this -> item && isset($this -> item -> media)){
	$image_gallery   = $this -> item -> media;
	if(isset($image_gallery[$this -> _name])) {
		$image_gallery   = $image_gallery[$this -> _name];
	}else{
		$image_gallery   = null;
	}
}
$image_gallery_tmp       =   uniqid('image_gallery_');
$addon                  =   AddonHelper::getPlugin($this->_type,$this->_name);
$params                 =   $this->params;
$image_gallery_file_type =   $params->get('image_gallery_file_type','bmp,gif,jpg,jpeg,png');
$image_gallery_file_type =   explode(',', $image_gallery_file_type);
for ($i = 0 ; $i< count($image_gallery_file_type); $i++) {
	$image_gallery_file_type[$i]  =   '"'.trim($image_gallery_file_type[$i]).'"';
}
$image_gallery_file_type=   is_array($image_gallery_file_type) ? implode(',', $image_gallery_file_type) : '';
$article_id             =   $this->item->id ? $this->item->id : 0;
$japp = Factory::getApplication();
$doc            = Factory::getApplication()->getDocument();

$wa = $doc -> getWebAssetManager();

$wa -> useStyle('com_tz_portfolio.dm-uploader');
$wa -> useScript('com_tz_portfolio.dm-uploader');
$wa -> useStyle('com_tz_portfolio.addon.mediatype.image_gallery.admin-style');

if ($japp->isClient('administrator')) {
//	$ajaxUrl    =   'index.php?option=com_tz_portfolio&view=addondatas&addon_id='.$addon->id.'&addon_task=gallery.ajax&folder='.$image_gallery_tmp;
	$ajaxUrl    =   'index.php?option=com_tz_portfolio&task=addon.exec&addon_id='.$addon->id.'&addon_task=ajax&folder='.$image_gallery_tmp;
} else {
	$input      =   $japp->input;
	$id         =   $input  -> get('a_id',0);
	$editUrl    =   $id ? '&layout=edit&id='.$id : '';
	$ajaxUrl    =   'index.php?option=com_tz_portfolio&view=addon&addon_task=gallery.ajax&addon_id='.$addon -> id.'&folder='.$image_gallery_tmp.$editUrl;
}

$wa -> addInlineScript('
var ImageGallery = window.ImageGallery || {};
jQuery.extend(ImageGallery, {
ajaxUrl                : "'.$ajaxUrl.'",
maxFileSize            : '.$params->get('image_gallery_file_size',10).',
extFilter              : ['.$image_gallery_file_type.']
});
');
$wa -> useScript('com_tz_portfolio.addon.mediatype.image_gallery.style_ui');
$wa -> useScript('com_tz_portfolio.addon.mediatype.image_gallery.image_gallery_uploader');

?>

<div id="tp-add-on__<?php echo $this -> _type.'-'.$this -> _name; ?>" class="addon-tab">
    <div class="container-addon">
        <div class="row-addon">
            <div class="col-addon">

                <!-- Our markup, the important part here! -->
                <div id="image_gallery_uploader" class="dm-uploader p-5">
                    <h3 class="mb-5 mt-5 text-muted"><?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_DROP_DRAG'); ?></h3>

                    <div class="btn btn-primary btn-block mb-5">
                        <span><?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_OPEN_FILE'); ?></span>
                        <input type="file" title='Click to add Files' />
                    </div>
                </div><!-- /uploader -->

            </div>
            <div class="col-addon">
                <div class="card h-100">
                    <div class="card-header">
						<?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_FILE_LIST'); ?>
                    </div>

                    <ul class="list-unstyled p-2 d-flex flex-column col" id="image_gallery_files">
						<?php if (isset($image_gallery['url']) && count($image_gallery['url'])) : ?>
							<?php for ($i=0; $i<count($image_gallery['url']); $i++) :
								$image_item     =   $image_gallery['url'][$i];
								$image_title     =   $image_gallery['caption'][$i];
								if (preg_match('/media\/tz_portfolio_plus\/article\/cache/i', $image_item)) {
                                    $image_url  =   Uri::root().str_replace('.'
		                                    .File::getExt($image_item),'_o'
		                                    .'.'.File::getExt($image_item),$image_item);
                                } else {
								    $image_url  =   Uri::root().'/images/tz_portfolio/image_gallery/'.$this -> item ->id.'/'.$image_item;
                                }
								?>
                                <li class="media" data-name="<?php echo $image_item; ?>" data-source="server">
                                    <img class="mr-3 mb-2 preview-img" src="<?php echo $image_url; ?>" alt="Generic placeholder image">
                                    <div class="media-body mb-1">
                                        <p class="mb-2">
                                            <strong class="filename"><?php echo $image_item;
                                            ?></strong> - Status: <span class="status text-success">Available</span> - <em class="grid_featured">
                                                <input type="radio" name="image_featured" class="image_featured" value="<?php
                                                echo $image_item; ?>"<?php if (isset($image_gallery['featured'])
                                                    && $image_gallery['featured'] == $image_item) echo ' checked="checked"'; ?> /> <?php
                                                echo Text::_('JFEATURED'); ?></em> - <a href="#" class="delete_gallery_image"><?php
                                                echo Text::_('JACTION_DELETE'); ?></a>
                                        </p>
                                        <p class="mb-2">
                                            <input type="text" class="inputbox" name="image_gallery_image_title[]" placeholder="Title..." value="<?php echo $image_title; ?>" />
                                        </p>
                                        <div class="progress mb-2">
                                            <div class="progress-bar bg-primary bg-success"
                                                 role="progressbar"
                                                 style="width: 100%"
                                                 aria-valuenow="100" aria-valuemin="0" aria-valuemax="100">
                                            </div>
                                        </div>
                                        <hr class="mt-1 mb-1" />
                                    </div>
                                    <input type="hidden" name="image_gallery_image[]" class="image_gallery_url" value="<?php echo $image_item; ?>" />
                                    <input type="hidden" name="image_gallery_source[]" class="image_gallery_source" value="server" />
                                </li>
							<?php endfor; ?>
						<?php endif; ?>
                        <li class="text-muted text-center empty"<?php if (is_array($image_gallery) && count($image_gallery)) echo ' style="display: none;"'; ?>><?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_NO_FILE_UPLOADED'); ?></li>
                    </ul>
                </div>
            </div>
        </div><!-- /file list -->

        <div class="row-addon">
            <div class="col-addon">
                <div class="card h-100">
                    <div class="card-header">
						<?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_DEBUG_MESSAGES'); ?>
                    </div>

                    <ul class="list-group list-group-flush" id="image_gallery_debug">
                        <li class="list-group-item text-muted empty"><?php echo Text::_('PLG_MEDIATYPE_IMAGE_GALLERY_LOADING_PLUGIN'); ?></li>
                    </ul>
                </div>
            </div>
        </div> <!-- /debug -->

    </div> <!-- /container -->
    <input type="hidden" name="image_gallery_folder" id="image_gallery_folder" value="<?php echo $image_gallery_tmp; ?>" />
    <!-- File item template -->
    <script type="text/html" id="image_gallery_files_template">
        <li class="media">
            <img class="mr-3 mb-2 preview-img" src="https://via.placeholder.com/150" alt="Generic placeholder image">
            <div class="media-body mb-1">
                <p class="mb-2">
                    <strong class="filename">%%filename%%</strong> - Status: <span class="text-muted">Waiting</span> - <em class="grid_featured"><input type="radio" name="image_featured" class="image_featured" value="" /> <?php echo Text::_('JFEATURED'); ?></em> - <a href="#" class="delete_gallery_image"><?php echo Text::_('JACTION_DELETE'); ?></a>
                </p>
                <p class="mb-2">
                    <input type="text" class="inputbox form-control" name="image_gallery_image_title[]" placeholder="Title..." />
                </p>
                <div class="progress mb-2">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                         role="progressbar"
                         style="width: 0%"
                         aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
                <hr class="mt-1 mb-1" />
            </div>
            <input type="hidden" name="image_gallery_image[]" class="image_gallery_url" value="" />
            <input type="hidden" name="image_gallery_source[]" class="image_gallery_source" value="client" />
        </li>
    </script>

    <!-- Debug item template -->
    <script type="text/html" id="image_gallery_debug_template">
        <li class="list-group-item text-%%color%%"><strong>%%date%%</strong>: %%message%%</li>
    </script>
</div>