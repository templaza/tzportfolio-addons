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

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use TemPlaza\Component\TZ_Portfolio\Administrator\Library\TZ_PortfolioUri;

$form   = $this -> form;

if(!$form){
    return;
}

$wa     = Factory::getApplication() -> getDocument() -> getWebAssetManager();
$base   = TZ_PortfolioUri::root() . '/add-ons/content/feature/admin';

if(!$wa -> assetExists('script', 'tzportfolio.content.feature.admin')){
    $wa -> registerStyle('tzportfolio.content.feature.admin', $base . '/css/style.css', array('version' => 'auto'));
    $wa -> registerScript('tzportfolio.content.feature.admin', $base . '/js/script.js', array('version' => 'auto'),
        array('defer' => true));
}
$wa -> useStyle('tzportfolio.content.feature.admin')
    -> useScript('tzportfolio.content.feature.admin');

Text::script('PLG_CONTENT_FEATURE_ITEM');

// Without the editor option the two content fields are plain text areas
if(!(int) $this -> params -> get('feature_content_editor_enable', 1)){
    foreach($form -> getFieldset() as $field){
        if($field -> fieldname == 'feature_description'){
            $form -> setFieldAttribute('feature_description', 'type', 'textarea', $field -> group);
            $form -> setFieldAttribute('feature_description', 'rows', '5', $field -> group);
        }elseif($field -> fieldname == 'tzportfolio_addon_features'){
            $form -> setFieldAttribute('tzportfolio_addon_features', 'formsource',
                'components/com_tz_portfolio/add-ons/content/feature/admin/forms/feature_basic_item.xml', $field -> group);
        }
    }
}

foreach($form -> getFieldset() as $field){
    echo $field -> renderField();
}
