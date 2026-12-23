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

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Utility\Utility;
use TemPlaza\Component\TZ_Portfolio\AddOn\Mediatype\Viewer3d\Site\Helper\ViewerHelper;

$group = 'media.' . $this->_name;
$limit = (int) Utility::getMaxUploadSize();

ViewerHelper::loadAssets('admin/js/form.js');
Text::script('PLG_MEDIATYPE_VIEWER3D_JS_CAPTURED');
Text::script('PLG_MEDIATYPE_VIEWER3D_JS_TOO_LARGE');
Factory::getApplication()->getDocument()->addScriptOptions('tz_portfolio.viewer3d', [
    'root'  => Uri::root(),
    'limit' => $limit,
    'size'  => HTMLHelper::_('number.bytes', $limit),
]);

foreach (['type', 'model_file', 'model', 'image', 'title', 'view'] as $name) {
    echo $this->form->renderField($name, $group);
}
?>
<div class="control-group" id="tp-3d-form" hidden>
    <div class="control-label"><?php echo Text::_('PLG_MEDIATYPE_VIEWER3D_PREVIEW'); ?></div>
    <div class="controls">
        <div class="tp-3d tp-3d--form">
            <div class="tp-3d-stage"></div>
            <p class="tp-3d-message" role="status" hidden></p>
        </div>
        <p class="form-text"><?php echo Text::_('PLG_MEDIATYPE_VIEWER3D_PREVIEW_DESC'); ?></p>
        <button type="button" class="btn btn-secondary" disabled><?php echo Text::_('PLG_MEDIATYPE_VIEWER3D_CAPTURE'); ?></button>
        <span class="tp-3d-done" role="status"></span>
    </div>
</div>
