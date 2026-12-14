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
$base   = TZ_PortfolioUri::root() . '/add-ons/content/button/admin';

if(!$wa -> assetExists('script', 'tzportfolio.content.button.admin')){
    $wa -> registerStyle('tzportfolio.content.button.admin', $base . '/css/style.css', array('version' => 'auto'));
    $wa -> registerScript('tzportfolio.content.button.admin', $base . '/js/script.js', array('version' => 'auto'),
        array('defer' => true));
}
$wa -> useStyle('tzportfolio.content.button.admin')
    -> useScript('tzportfolio.content.button.admin');

Text::script('PLG_CONTENT_BUTTON_ITEM');

foreach($form -> getFieldset() as $field){
    echo $field -> renderField();
}
